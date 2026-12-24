<?php

use Illuminate\Support\Env;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $env = Env::getRepository();
    $this->previousOrigins = $env->get('CORS_ALLOWED_ORIGINS');
    $env->clear('CORS_ALLOWED_ORIGINS');
});

afterEach(function () {
    $env = Env::getRepository();
    $env->clear('CORS_ALLOWED_ORIGINS');
    if ($this->previousOrigins !== null) {
        $env->set('CORS_ALLOWED_ORIGINS', $this->previousOrigins);
    }
});

test('preflight echoes each configured origin', function () {
    Env::getRepository()->set('CORS_ALLOWED_ORIGINS', 'https://one.example.test, https://two.example.test/');
    $this->refreshApplication();

    foreach (['https://one.example.test', 'https://two.example.test'] as $origin) {
        $this->withHeaders(['Origin' => $origin, 'Access-Control-Request-Method' => 'GET'])
            ->options('/api/v1/auth/me')->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', $origin);
    }
});

test('only the frontend origin is allowed when the list is unset', function () {
    $this->refreshApplication();
    $origin = rtrim(config('app.frontend_url'), '/');
    $this->withHeader('Origin', $origin)->getJson('/api/v1/auth/me')
        ->assertUnauthorized()->assertHeader('Access-Control-Allow-Origin', $origin);
    $this->withHeader('Origin', 'https://unlisted.example.invalid')->getJson('/api/v1/auth/me')
        ->assertUnauthorized()->assertHeaderMissing('Access-Control-Allow-Origin');
});

test('API requests without an Origin header retain their authentication response', function () {
    $this->get('/api/v1/auth/me')->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.')
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});
