<?php

use App\Models\User;
use App\Services\AI\AiEndpointGuard;
use App\Services\AI\AIGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['ai.allowed_hosts' => [], 'ai.allow_loopback' => false]);
});

it('rejects loopback settings without storing the destination', function (string $host) {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin'));

    $this->actingAs($admin, 'sanctum')
        ->putJson('/api/v1/admin/ai-settings', ['base_url' => "https://{$host}/v1"])
        ->assertUnprocessable()->assertJsonPath('errors.base_url.0', AiEndpointGuard::REJECTED);
    $this->assertDatabaseMissing('settings', ['key' => 'ai.base_url']);
})->with(['127.0.0.1', 'localhost']);

it('rejects a host when any DNS answer is non-public', function (string $address) {
    $guard = new AiEndpointGuard(fn () => ['93.184.216.34', $address]);

    expect(fn () => $guard->resolve('https://ai.example.test/v1'))
        ->toThrow(InvalidArgumentException::class, AiEndpointGuard::REJECTED);
})->with(['10.0.0.5', '169.254.169.254', '203.0.113.10', '0.0.0.0', '224.0.0.1', '::', '::1', 'fd00::1', 'fe80::1', 'ff02::1', '::ffff:127.0.0.1']);

it('accepts public DNS answers only for exact allowlisted hosts when configured', function () {
    $guard = new AiEndpointGuard(fn () => ['93.184.216.34', '2606:4700:4700::1111']);
    $url = 'https://ai.example.test/v1';
    expect($guard->resolve($url))->toBe(['host' => 'ai.example.test', 'ip' => '93.184.216.34', 'port' => 443]);
    config(['ai.allowed_hosts' => [' AI.EXAMPLE.TEST ']]);
    $guard->assertAllowed($url);
    expect(fn () => $guard->assertAllowed('https://sub.ai.example.test/v1'))
        ->toThrow(InvalidArgumentException::class, AiEndpointGuard::REJECTED);
});

it('requires HTTPS outside local and testing and ignores loopback opt-in in production', function () {
    config(['ai.allow_loopback' => true]);
    $guard = new AiEndpointGuard(fn () => ['93.184.216.34']);
    expect($guard->resolve('http://localhost:8080/v1')['ip'])->toBe('127.0.0.1');

    app()->detectEnvironment(fn () => 'production');
    foreach (['http://ai.example.test/v1', 'https://127.0.0.1/v1'] as $url) {
        expect(fn () => $guard->assertAllowed($url))->toThrow(InvalidArgumentException::class, AiEndpointGuard::REJECTED);
    }
});

it('pins the checked IP and preserves the provider hostname without proxies or redirects', function () {
    if (! extension_loaded('curl')) {
        $this->markTestSkipped('Provider request pinning requires ext-curl.');
    }

    config(['ai.base_url' => 'https://ai.example.test:8443/v1', 'ai.api_key' => 'test-api-key']);
    $answers = [['2606:4700:4700::1111'], ['10.0.0.5']];
    app()->instance(AiEndpointGuard::class, new AiEndpointGuard(function (string $host) use (&$answers) {
        expect($host)->toBe('ai.example.test');

        return array_shift($answers);
    }));

    Http::fake(function (Request $request, array $options) {
        expect($request->url())->toBe('https://ai.example.test:8443/v1/models')
            ->and($request->header('Host'))->toBe(['ai.example.test:8443'])
            ->and($options['allow_redirects'])->toBeFalse()
            ->and($options['proxy'])->toBe('')
            ->and($options['curl'][CURLOPT_RESOLVE])->toBe(['ai.example.test:8443:[2606:4700:4700::1111]']);

        return Http::response();
    });

    $gateway = app(AIGatewayService::class);
    expect($gateway->testConnection()['status'])->toBe(200)
        ->and($gateway->testConnection()['status'])->toBe(502);
    Http::assertSentCount(1);
});
