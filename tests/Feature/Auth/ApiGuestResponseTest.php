<?php

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(TestCase::class);

test('protected API routes return JSON 401 without an accept header or a web login route', function (string $uri) {
    expect(Route::has('login'))->toBeFalse();

    $this->get($uri)->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.'])
        ->assertHeaderMissing('Location');
})->with(['/api/v1/auth/me', '/api/v1/courses']);

test('removed Blade pages return not found', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with(['/dashboard', '/admin/users']);
