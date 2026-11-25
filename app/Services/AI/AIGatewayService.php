<?php

namespace App\Services\AI;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Topic;
use App\Services\DTOs\AIGradingResult;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AIGatewayService
{
    private const UNAVAILABLE_MESSAGE = 'The AI service is temporarily unavailable.';

    public function __construct(
        protected Factory $http,
        protected string $provider,
        protected string $primaryModel,
        protected string $fallbackModel,
        protected int $timeout,
        protected int $maxRetries,
        protected float $temperature,
        protected int $tokenLimit,
    ) {}

    /**
     * The model id actually used by the most recent request (useful for
     * logging when the fallback model kicked in).
     */
    protected ?string $lastModelId = null;

    public function lastModelId(): ?string
    {
        return $this->lastModelId;
    }

    public function gradeAnswer(Question $question, Answer $answer): AIGradingResult
    {
        $prompt = (new GradingPromptBuilder)->build($question, $answer);

        // Timeout in constructor is in ms, convert to seconds for Guzzle HTTP client timeout
        $timeoutSeconds = max(1, (int) ceil($this->timeout / 1000));

        $response = $this->requestWithFallback(fn (string $modelId, string $provider, string $apiKey) => $this->http->withToken($apiKey)
            ->timeout($timeoutSeconds)
            ->post($this->endpoint('chat/completions', $provider), [
                'model' => $modelId,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are an academic grading assistant. Respond ONLY with valid JSON.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => $this->temperature,
                'max_tokens' => $this->tokenLimit,
            ]));

        $content = $this->completionContent($response);
        $score = $content['score'] ?? null;

        if (! is_numeric($score) || ! is_finite((float) $score)) {
            $this->invalidCompletion('Missing or invalid grading score.');
        }

        return AIGradingResult::fromArray([
            'score' => (float) $score,
            'feedback' => is_string($content['feedback'] ?? null) ? $content['feedback'] : '',
            'confidence' => is_numeric($content['confidence'] ?? null) ? (float) $content['confidence'] : 0.5,
            'matched_criteria' => $content['matched_criteria'] ?? null,
            'prompt' => $prompt,
            'raw_response' => $response->json(),
            'usage' => $this->normalizeUsage($response->json('usage')),
        ], (float) $question->points);
    }

    public function generateQuestions(Topic $topic, GenerationOptions $options): array
    {
        $prompt = (new QuestionGenerationPromptBuilder)->build($topic, $options);

        $timeoutSeconds = max(1, (int) ceil($this->timeout / 1000));

        $response = $this->requestWithFallback(fn (string $modelId, string $provider, string $apiKey) => $this->http->withToken($apiKey)
            ->timeout($timeoutSeconds)
            ->post($this->endpoint('chat/completions', $provider), [
                'model' => $modelId,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a question generation assistant. Respond ONLY with valid JSON.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => $this->temperature,
                'max_tokens' => $this->tokenLimit,
            ]));

        $questions = $this->completionContent($response)['questions'] ?? null;

        if (! is_array($questions) || ! array_is_list($questions) || array_filter($questions, 'is_array') !== $questions) {
            $this->invalidCompletion('Missing or invalid questions list.');
        }

        return $questions;
    }

    /**
     * Lightweight provider health probe that measures round-trip latency.
     * Used by the admin AI Settings "API Engine Connection" card.
     */
    public function healthCheck(): array
    {
        $start = microtime(true);

        try {
            $apiKey = $this->providerKey($this->provider);
            $response = $this->http->withToken($apiKey)
                ->timeout(min(5, max(1, (int) ceil($this->timeout / 1000))))
                ->get($this->endpoint('models', $this->provider));

            $this->ensureSuccessful($response);

            return [
                'healthy' => true,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'error' => null,
                'checked_at' => now(),
            ];
        } catch (Throwable $e) {
            Log::warning('AI provider health check failed.', [
                'provider' => $this->provider,
                'exception' => $e,
            ]);

            return [
                'healthy' => false,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'error' => self::UNAVAILABLE_MESSAGE,
                'checked_at' => now(),
            ];
        }
    }

    /**
     * Cycle through the primary then fallback model on each retry attempt.
     */
    private function requestWithFallback(callable $buildRequest): Response
    {
        $models = $this->fallbackModel !== '' && $this->fallbackModel !== $this->primaryModel
            ? [$this->primaryModel, $this->fallbackModel]
            : [$this->primaryModel];

        $availableModels = [];
        foreach ($models as $modelKey) {
            $provider = $this->modelProvider($modelKey);
            try {
                $availableModels[] = [$this->modelId($modelKey), $provider, $this->providerKey($provider)];
            } catch (RuntimeException) {
                continue;
            }
        }

        $this->lastModelId = null;
        for ($attempt = 0; $availableModels !== [] && $attempt < max(1, $this->maxRetries); $attempt++) {
            [$modelId, $provider, $apiKey] = $availableModels[$attempt % count($availableModels)];
            $this->lastModelId = $modelId;

            try {
                $response = $buildRequest($modelId, $provider, $apiKey);
                $this->ensureSuccessful($response);

                return $response;
            } catch (Throwable $e) {
                Log::warning('AI provider request failed.', [
                    'model' => $modelId,
                    'attempt' => $attempt + 1,
                    'exception' => $e,
                ]);
            }
        }

        throw new RuntimeException(self::UNAVAILABLE_MESSAGE);
    }

    private function ensureSuccessful(Response $response): void
    {
        $response->throw();

        if (! $response->successful()) {
            throw new RuntimeException('Unexpected AI provider HTTP status: '.$response->status());
        }
    }

    private function completionContent(Response $response): array
    {
        $content = $response->json('choices.0.message.content');

        if (is_string($content)) {
            $content = json_decode($content, true);
        }

        if (! is_array($content) || array_is_list($content)) {
            $this->invalidCompletion('Expected a JSON object in message.content.');
        }

        return $content;
    }

    private function invalidCompletion(string $reason): never
    {
        Log::warning('AI provider returned an invalid completion.', [
            'model' => $this->lastModelId,
            'reason' => $reason,
        ]);

        throw new RuntimeException(self::UNAVAILABLE_MESSAGE);
    }

    private function normalizeUsage(mixed $usage): array
    {
        $usage = is_array($usage) ? $usage : [];

        return [
            'input_tokens' => (int) ($usage['prompt_tokens'] ?? $usage['input_tokens'] ?? 0),
            'output_tokens' => (int) ($usage['completion_tokens'] ?? $usage['output_tokens'] ?? 0),
        ];
    }

    private function modelId(string $key): string
    {
        return config("ai.models.$key.id", $key);
    }

    private function modelProvider(string $key): string
    {
        return config("ai.models.$key.provider", $this->provider);
    }

    private function providerKey(string $provider): string
    {
        $key = (string) config("services.{$provider}.api_key", '');
        if (trim($key) === '') {
            Log::warning('Skipping AI provider without credentials.', ['provider' => $provider]);

            throw new RuntimeException(self::UNAVAILABLE_MESSAGE);
        }

        return $key;
    }

    private function endpoint(string $path, string $provider): string
    {
        return match ($provider) {
            'openai' => 'https://api.openai.com/v1/'.$path,
            'anthropic' => 'https://api.anthropic.com/v1/'.$path,
            default => throw new \InvalidArgumentException("Unknown AI provider: {$provider}"),
        };
    }
}
