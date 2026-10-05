<?php

namespace App\Services\AI;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Topic;
use App\Services\DTOs\AIGradingResult;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;

class AIGatewayService
{
    public function __construct(
        protected Factory $http,
        protected string $provider,
        protected string $apiKey,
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

        $response = $this->requestWithFallback(fn (string $modelId) => $this->http->withToken($this->apiKey)
            ->timeout($timeoutSeconds)
            ->post($this->endpoint('chat/completions', $this->modelProvider($modelId)), [
                'model' => $modelId,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are an academic grading assistant. Respond ONLY with valid JSON.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => $this->temperature,
                'max_tokens' => $this->tokenLimit,
            ]));

        $data = $response->json();

        return AIGradingResult::fromArray([
            'score' => (float) ($data['choices'][0]['message']['content']['score'] ?? 0),
            'feedback' => (string) ($data['choices'][0]['message']['content']['feedback'] ?? ''),
            'confidence' => (float) ($data['choices'][0]['message']['content']['confidence'] ?? 0.5),
            'matched_criteria' => $data['choices'][0]['message']['content']['matched_criteria'] ?? null,
            'prompt' => $prompt,
            'raw_response' => $data,
            'usage' => $this->normalizeUsage($data['usage'] ?? []),
        ], (float) $question->points);
    }

    public function generateQuestions(Topic $topic, GenerationOptions $options): array
    {
        $prompt = (new QuestionGenerationPromptBuilder)->build($topic, $options);

        $timeoutSeconds = max(1, (int) ceil($this->timeout / 1000));

        $response = $this->requestWithFallback(fn (string $modelId) => $this->http->withToken($this->apiKey)
            ->timeout($timeoutSeconds)
            ->post($this->endpoint('chat/completions', $this->modelProvider($modelId)), [
                'model' => $modelId,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a question generation assistant. Respond ONLY with valid JSON.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => $this->temperature,
                'max_tokens' => $this->tokenLimit,
            ]));

        $data = $response->json();

        return $data['choices'][0]['message']['content']['questions'] ?? [];
    }

    /**
     * Lightweight provider health probe that measures round-trip latency.
     * Used by the admin AI Settings "API Engine Connection" card.
     */
    public function healthCheck(): array
    {
        $start = microtime(true);

        try {
            $this->http->withToken($this->apiKey)
                ->timeout(min($this->timeout, 5000))
                ->get($this->endpoint('models', $this->provider));

            return [
                'healthy' => true,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'error' => null,
                'checked_at' => now(),
            ];
        } catch (\Throwable $e) {
            return [
                'healthy' => false,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'error' => $e->getMessage(),
                'checked_at' => now(),
            ];
        }
    }

    /**
     * Cycle through the primary then fallback model on each retry attempt.
     */
    private function requestWithFallback(callable $buildRequest): Response
    {
        $models = array_values(array_unique(array_filter([$this->primaryModel, $this->fallbackModel])));
        $attempt = 0;
        $lastException = null;

        while ($attempt < $this->maxRetries) {
            $modelKey = $models[$attempt % count($models)] ?? $this->primaryModel;
            $modelId = $this->modelId($modelKey);
            $this->lastModelId = $modelId;

            try {
                return $buildRequest($modelId);
            } catch (\Throwable $e) {
                $lastException = $e;
                $attempt++;
            }
        }

        throw $lastException;
    }

    private function normalizeUsage(array $usage): array
    {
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

    private function endpoint(string $path, string $provider): string
    {
        return match ($provider) {
            'openai' => 'https://api.openai.com/v1/'.$path,
            'anthropic' => 'https://api.anthropic.com/v1/'.$path,
            default => throw new \InvalidArgumentException("Unknown AI provider: {$provider}"),
        };
    }
}
