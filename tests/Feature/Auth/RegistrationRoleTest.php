<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'student']);
    Role::firstOrCreate(['name' => 'teacher']);
});

test('public registration always assigns student role even if teacher role is requested', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'John Teacher Attempt',
        'email' => 'john.attempt@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'teacher',
    ]);

    $response->assertStatus(201);

    $user = User::where('email', 'john.attempt@example.com')->firstOrFail();
    expect($user->hasRole('student'))->toBeTrue();
    expect($user->hasRole('teacher'))->toBeFalse();
});
