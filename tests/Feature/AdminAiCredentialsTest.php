<?php

use App\Models\Answer;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use App\Services\AI\AiCredentials;
use App\Services\AI\AIGatewayService;
use App\Services\AI\AiEndpointGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    app()->instance(AiEndpointGuard::class, new AiEndpointGuard(fn (string $host) => $host === 'provider.example.test' ? ['93.184.216.34'] : []));
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findOrCreate('admin'));
    $this->actingAs($this->admin, 'sanctum');
    $this->path = '/api/v1/admin/ai-settings';
    $this->key = 'fixture-admin-credential-abcd';
    $this->url = 'https://provider.example.test/v1';
});

it('encrypts both fields and returns only the masked key and metadata', function () {
    $this->putJson($this->path, ['api_key' => $this->key, 'base_url' => $this->url])
        ->assertOk()->assertDontSee($this->key, false);
    $this->putJson($this->path, ['api_key' => '', 'timeout_ms' => 45000])->assertOk();
    $this->getJson($this->path)
        ->assertOk()
        ->assertJsonPath('data.credentials.api_key.configured', true)
        ->assertJsonPath('data.credentials.api_key.masked', '••••abcd')
        ->assertJsonPath('data.credentials.api_key.updated_by', $this->admin->id)
        ->assertJsonPath('data.credentials.base_url.value', $this->url)
        ->assertJsonPath('data.timeout_ms', 45000)
        ->assertJsonStructure(['data' => ['credentials' => ['api_key' => ['updated_at']]]])
        ->assertDontSee($this->key, false);
    foreach (['api_key' => $this->key, 'base_url' => $this->url] as $field => $value) {
        $raw = DB::table('settings')->where('key', 'ai.'.$field)->value('value');
        expect($raw)->not->toContain($value);
        expect(Crypt::decryptString(json_decode($raw, true)))->toBe($value);
    }
    $events = DB::table('activity_log')->where('event', 'ai_credentials.updated')->get();
    expect($events)->toHaveCount(2);
    expect($events->pluck('causer_id')->all())->toBe([$this->admin->id, $this->admin->id]);
    expect($events->pluck('properties')->implode(' '))->toContain('api_key')->not->toContain($this->key, $this->url);
    $csv = $this->get('/api/v1/admin/activity-log/export')->assertOk()->streamedContent();
    expect($csv)->not->toContain($this->key, $this->url, 'ai_credentials.updated');
    $this->getJson('/api/v1/admin/analytics')->assertOk()->assertDontSee($this->key, false)->assertDontSee($this->url, false);
    Http::assertNothingSent();
});

it('replaces the key and resolves bootstrap values after both deletes', function () {
    config(['ai.api_key' => 'bootstrap-key-for-testing', 'ai.base_url' => 'https://bootstrap.example.test/v1']);
    $this->putJson($this->path, ['api_key' => $this->key, 'base_url' => $this->url])->assertOk();
    $this->putJson($this->path, ['api_key' => 'fixture-replacement-key-1234'])->assertOk();
    $this->getJson($this->path)->assertJsonPath('data.credentials.api_key.masked', '••••1234');
    $this->deleteJson($this->path.'/api-key')->assertNoContent();
    $this->deleteJson($this->path.'/base-url')->assertNoContent();
    expect(Setting::whereIn('key', ['ai.api_key', 'ai.base_url'])->exists())->toBeFalse();
    expect(app(AiCredentials::class)->resolve('openai'))->toBe([
        'api_key' => 'bootstrap-key-for-testing', 'base_url' => 'https://bootstrap.example.test/v1',
    ]);
    $this->assertDatabaseHas('activity_log', ['event' => 'ai_credentials.deleted', 'causer_id' => $this->admin->id]);
});

it('denies non-admin credential requests', function () {
    $student = User::factory()->create();
    $student->assignRole(Role::findOrCreate('student', 'web'));
    $this->actingAs($student, 'sanctum');
    foreach ([['GET', ''], ['PUT', ''], ['DELETE', '/api-key'], ['DELETE', '/base-url'], ['POST', '/test']] as [$method, $path]) {
        $this->json($method, $this->path.$path)->assertForbidden();
    }
    Http::assertNothingSent();
});

it('rejects invalid keys and URLs', function () {
    foreach (['short', ' fixture-admin-credential-abcd', str_repeat(' ', 20), str_repeat('a', 201)] as $key) {
        $this->putJson($this->path, ['api_key' => $key])->assertUnprocessable()->assertJsonValidationErrors('api_key');
    }
    foreach (['invalid', 'ftp://provider.example.test', 'https://user:pass@provider.example.test/v1', 'https://provider.example.test/?key=bad'] as $url) {
        $this->putJson($this->path, ['base_url' => $url])->assertUnprocessable()->assertJsonValidationErrors('base_url');
    }
    app()->detectEnvironment(fn () => 'production');
    $this->putJson($this->path, ['base_url' => 'http://provider.example.test/v1'])->assertUnprocessable();
});

it('probes the resolved endpoint once, returns only status metadata and throttles attempts', function () {
    $this->putJson($this->path, ['api_key' => $this->key, 'base_url' => $this->url])->assertOk();
    Http::fake([$this->url.'/models' => Http::response(['provider_echo' => $this->key], 401)]);
    $this->postJson($this->path.'/test')->assertOk()
        ->assertJsonPath('ok', false)->assertJsonPath('status', 401)
        ->assertJsonStructure(['latency_ms'])->assertDontSee($this->key, false);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && $request->url() === $this->url.'/models'
        && $request->hasHeader('Authorization', 'Bearer '.$this->key));
    for ($i = 0; $i < 4; $i++) {
        $this->postJson($this->path.'/test')->assertOk();
    }
    $this->postJson($this->path.'/test')->assertTooManyRequests();
    Http::assertSentCount(5);
});

it('disallows environment fallback in production by default and never calls without credentials', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['ai.api_key' => $this->key, 'ai.base_url' => $this->url, 'ai.env_fallback' => false]);
    $this->getJson($this->path)->assertJsonPath('data.credentials.api_key.configured', false);
    $this->postJson($this->path.'/test')->assertExactJson(['ok' => false, 'status' => 412, 'latency_ms' => 0]);
    expect(fn () => app(AIGatewayService::class)->gradeAnswer(
        new Question(['prompt' => 'Example', 'type' => 'essay', 'points' => 10]),
        new Answer(['answer_text' => 'Example']),
    ))->toThrow(RuntimeException::class, 'AI not configured.');
    Http::assertNothingSent();
    config(['ai.env_fallback' => true]);
    $this->getJson($this->path)->assertJsonPath('data.credentials.api_key.configured', true);
});

it('uses the stored credentials for AI grading and redacts an echoed secret from grading data', function () {
    $this->putJson($this->path, ['api_key' => $this->key, 'base_url' => $this->url])->assertOk();
    Http::fake([$this->url.'/chat/completions' => Http::response([
        'choices' => [['message' => ['content' => ['score' => 7, 'feedback' => $this->key]]]],
    ])]);

    $grade = app(AIGatewayService::class)->gradeAnswer(
        new Question(['prompt' => 'Example', 'type' => 'essay', 'points' => 10]),
        new Answer(['answer_text' => 'Example']),
    );

    expect($grade->feedback)->toBe('[redacted]');
    expect(json_encode($grade->rawResponse))->not->toContain($this->key);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === $this->url.'/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer '.$this->key));
});
