<?php

use Illuminate\Support\Env;
use Tests\TestCase;

uses(TestCase::class);

test('API preflight allows the configured frontend origin', function () {
    $origin = 'https://learn.example.test';
    $env = Env::getRepository();
    $previous = $env->get('FRONTEND_URL');
    try {
        $env->clear('FRONTEND_URL');
        $env->set('FRONTEND_URL', $origin.'/');
        $this->refreshApplication();

        expect(config('cors.allowed_origins'))->toContain($origin);
        $this->withHeaders([
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/v1/auth/me')->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    } finally {
        $env->clear('FRONTEND_URL');
        if ($previous !== null) {
            $env->set('FRONTEND_URL', $previous);
        }
    }
});
