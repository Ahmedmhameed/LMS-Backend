<?php

use App\Enums\QuestionType;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Topic;
use App\Services\AI\AIGatewayService;
use App\Services\AI\AiEndpointGuard;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['services.openai.api_key' => 'test-key']);
    app()->instance(AiEndpointGuard::class, new AiEndpointGuard(fn (string $host) => $host === 'api.openai.com' ? ['93.184.216.34'] : []));

    $this->gateway = new AIGatewayService(
        http: app(Factory::class),
        provider: 'openai',
        primaryModel: 'gpt-4o',
        fallbackModel: 'gpt-4o-mini',
        timeout: 5000,
        maxRetries: 2,
        temperature: 0.7,
        tokenLimit: 1024,
    );
    $this->question = new Question(['prompt' => 'Explain caching.', 'type' => QuestionType::Essay, 'points' => 10]);
    $this->answer = new Answer(['answer_text' => 'Caching stores reusable results.']);
    $this->topic = new Topic(['title' => 'Caching', 'curriculum_text' => 'Caching stores reusable results.']);
});

it('hides provider errors after exhausting retries', function () {
    Log::spy();
    Http::fake([
        'api.openai.com/v1/chat/completions' => Http::response(['error' => 'Internal provider details'], 500),
    ]);

    expect(fn () => $this->gateway->gradeAnswer($this->question, $this->answer))
        ->toThrow(RuntimeException::class, 'The AI service is temporarily unavailable.');

    Http::assertSentCount(2);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'AI provider request failed.'
        && $context === ['model' => $context['model'], 'attempt' => $context['attempt'], 'status' => 500])->twice();
});

it('uses the fallback model after an HTTP failure', function () {
    $completion = ['choices' => [['message' => ['content' => ['score' => 7]]]]];
    Http::fake([
        'api.openai.com/v1/chat/completions' => Http::sequence()
            ->pushStatus(500)
            ->push($completion),
    ]);

    $grade = $this->gateway->gradeAnswer($this->question, $this->answer);

    expect($grade->score)->toBe(7.0)
        ->and($this->gateway->lastModelId())->toBe('gpt-4o-mini');
    expect(Http::recorded()->map(fn (array $pair) => $pair[0]['model'])->all())
        ->toBe(['gpt-4o', 'gpt-4o-mini']);
});

it('grades valid completions in both formats', function (bool $encodeContent) {
    $content = ['score' => 8.5, 'feedback' => 'Good explanation.', 'confidence' => 0.9, 'matched_criteria' => ['Definition']];
    Http::fake([
        'api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => $encodeContent ? json_encode($content, JSON_THROW_ON_ERROR) : $content]]],
            'usage' => ['prompt_tokens' => 24, 'completion_tokens' => 12],
        ]),
    ]);

    $grade = $this->gateway->gradeAnswer($this->question, $this->answer);

    expect($grade->score)->toBe(8.5)
        ->and($grade->feedback)->toBe('Good explanation.')
        ->and($grade->confidence)->toBe(0.9)
        ->and($grade->matchedCriteria)->toBe(['Definition'])
        ->and($grade->usage)->toBe(['input_tokens' => 24, 'output_tokens' => 12]);
})->with(['JSON text' => true, 'structured object' => false]);

it('reads generated questions in both formats', function (bool $encodeContent) {
    $content = ['questions' => [['prompt' => 'What is caching?', 'type' => 'short_answer', 'difficulty' => 'easy', 'points' => 2]]];
    Http::fake([
        'api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => $encodeContent ? json_encode($content, JSON_THROW_ON_ERROR) : $content]]],
        ]),
    ]);

    expect($this->gateway->generateQuestions($this->topic, new GenerationOptions))->toBe($content['questions']);
})->with(['JSON text' => true, 'structured object' => false]);

it('rejects a successful response with no usable completion', function (array|string $responseBody) {
    Http::fake([
        'api.openai.com/v1/chat/completions' => Http::response($responseBody),
    ]);

    expect(fn () => $this->gateway->gradeAnswer($this->question, $this->answer))
        ->toThrow(RuntimeException::class, 'The AI service is temporarily unavailable.');
    Http::assertSentCount(1);
})->with([
    'plain message content' => [['choices' => [['message' => ['content' => 'Internal provider details']]]]],
    'plain HTTP body' => ['Internal provider details'],
    'structured response without a score' => [['choices' => [['message' => ['content' => ['feedback' => 'Missing score']]]]]],
]);

it('reports an unhealthy provider after a failed HTTP probe without returning provider details', function () {
    Http::fake([
        'api.openai.com/v1/models' => Http::response(['error' => 'Internal provider details'], 500),
    ]);

    expect($this->gateway->healthCheck())
        ->toMatchArray(['healthy' => false, 'error' => 'The AI service is temporarily unavailable.']);
    Http::assertSentCount(1);
});
