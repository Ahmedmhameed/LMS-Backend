<?php

namespace App\Services\AI;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Topic;
use App\Services\DTOs\AIGradingResult;
use App\Services\DTOs\GenerationOptions;
use GuzzleHttp\Handler\CurlHandler;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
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

        $response = $this->requestWithFallback(fn (string $modelId, string $baseUrl, #[\SensitiveParameter] string $apiKey) => $this->providerRequest($baseUrl, $apiKey)
            ->timeout($timeoutSeconds)
            ->post(rtrim($baseUrl, '/').'/chat/completions', [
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
            'raw_response' => $response,
            'usage' => $this->normalizeUsage($response['usage'] ?? null),
        ], (float) $question->points);
    }

    public function generateQuestions(Topic $topic, GenerationOptions $options): array
    {
        $prompt = (new QuestionGenerationPromptBuilder)->build($topic, $options);

        $timeoutSeconds = max(1, (int) ceil($this->timeout / 1000));

        $response = $this->requestWithFallback(fn (string $modelId, string $baseUrl, #[\SensitiveParameter] string $apiKey) => $this->providerRequest($baseUrl, $apiKey)
            ->timeout($timeoutSeconds)
            ->post(rtrim($baseUrl, '/').'/chat/completions', [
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
        $result = $this->testConnection();

        return [
            'healthy' => $result['ok'],
            'latency_ms' => $result['latency_ms'],
            'error' => $result['ok'] ? null : ($result['status'] === 412 ? AiCredentials::NOT_CONFIGURED : self::UNAVAILABLE_MESSAGE),
            'checked_at' => now(),
        ];
    }

    /** @return array{ok: bool, status: int, latency_ms: int} */
    public function testConnection(): array
    {
        $start = hrtime(true);
        $credentials = app(AiCredentials::class)->resolve($this->provider);
        if ($credentials['api_key'] === null || $credentials['base_url'] === null) {
            return ['ok' => false, 'status' => 412, 'latency_ms' => 0];
        }

        try {
            $response = $this->providerRequest($credentials['base_url'], $credentials['api_key'])
                ->timeout(min(5, max(1, (int) ceil($this->timeout / 1000))))
                ->get(rtrim($credentials['base_url'], '/').'/models');
            $status = $response->status();
        } catch (Throwable) {
            $status = 502;
        }

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'latency_ms' => (int) ((hrtime(true) - $start) / 1_000_000),
        ];
    }

    /**
     * Cycle through the primary then fallback model on each retry attempt.
     */
    private function requestWithFallback(callable $buildRequest): array
    {
        $models = $this->fallbackModel !== '' && $this->fallbackModel !== $this->primaryModel
            ? [$this->primaryModel, $this->fallbackModel]
            : [$this->primaryModel];

        $availableModels = [];
        foreach ($models as $modelKey) {
            $provider = $this->modelProvider($modelKey);
            $credentials = app(AiCredentials::class)->resolve($provider);
            if ($credentials['api_key'] === null || $credentials['base_url'] === null) {
                Log::warning('Skipping AI provider without credentials.', ['provider' => $provider]);

                continue;
            }
            $availableModels[] = [$this->modelId($modelKey), $credentials['base_url'], $credentials['api_key']];
        }

        $this->lastModelId = null;
        if ($availableModels === []) {
            throw new RuntimeException(AiCredentials::NOT_CONFIGURED);
        }

        for ($attempt = 0; $attempt < max(1, $this->maxRetries); $attempt++) {
            [$modelId, $baseUrl, $apiKey] = $availableModels[$attempt % count($availableModels)];
            $this->lastModelId = $modelId;

            $status = null;
            try {
                $response = $buildRequest($modelId, $baseUrl, $apiKey);
                $status = $response->status();
                $this->ensureSuccessful($response);

                $payload = $response->json();

                return is_array($payload) ? $this->redactCredential($payload, $apiKey) : [];
            } catch (Throwable) {
                Log::warning('AI provider request failed.', [
                    'model' => $modelId,
                    'attempt' => $attempt + 1,
                    'status' => $status,
                ]);
            }
        }

        throw new RuntimeException(self::UNAVAILABLE_MESSAGE);
    }

    private function providerRequest(string $baseUrl, #[\SensitiveParameter] string $apiKey): PendingRequest
    {
        $target = app(AiEndpointGuard::class)->resolve($baseUrl);
        if (! extension_loaded('curl')) {
            throw new RuntimeException(self::UNAVAILABLE_MESSAGE);
        }

        // Use cURL directly so a proxy or alternate transport cannot bypass address pinning.
        $options = [CURLOPT_PROXY => '', CURLOPT_FRESH_CONNECT => true, CURLOPT_FORBID_REUSE => true];
        if (filter_var($target['host'], FILTER_VALIDATE_IP) === false) {
            $ip = str_contains($target['ip'], ':') ? '['.$target['ip'].']' : $target['ip'];
            $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $target['host'], $target['port'], $ip)];
        }

        return $this->http->withToken($apiKey)
            ->setHandler(new CurlHandler)
            ->withoutRedirecting()
            ->withOptions(['proxy' => '', 'curl' => $options]);
    }

    private function ensureSuccessful(Response $response): void
    {
        if (! $response->successful()) {
            throw new RuntimeException('Unexpected AI provider HTTP status: '.$response->status());
        }
    }

    private function completionContent(array $response): array
    {
        $content = data_get($response, 'choices.0.message.content');

        if (is_string($content)) {
            $content = json_decode($content, true);
        }

        if (! is_array($content) || array_is_list($content)) {
            $this->invalidCompletion('Expected a JSON object in message.content.');
        }

        return $content;
    }

    private function redactCredential(array $payload, #[\SensitiveParameter] string $key): array
    {
        $redacted = [];
        foreach ($payload as $field => $value) {
            $field = is_string($field) ? str_replace($key, '[redacted]', $field) : $field;
            $redacted[$field] = match (true) {
                is_string($value) => str_replace($key, '[redacted]', $value),
                is_array($value) => $this->redactCredential($value, $key),
                default => $value,
            };
        }

        return $redacted;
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
}
