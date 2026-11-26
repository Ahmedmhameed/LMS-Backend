<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('password recovery acknowledges existing and unknown addresses identically and emails a frontend link', function (string $endpoint) {
    Notification::fake();
    config(['app.frontend_url' => 'https://lms.example.test/']);
    $user = User::factory()->create(['email' => 'student+reset@example.test']);

    $existing = $this->postJson($endpoint, ['email' => $user->email])->assertOk();
    $this->postJson($endpoint, ['email' => 'missing@example.test'])
        ->assertOk()->assertExactJson($existing->json());
    $this->postJson($endpoint, ['email' => $user->email])
        ->assertOk()->assertExactJson($existing->json());

    Notification::assertCount(1);
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return $url === 'https://lms.example.test/reset-password?token='.rawurlencode($notification->token)
            .'&email=student%2Breset%40example.test';
    });
})->with(['/api/v1/auth/forgot-password', '/forgot-password']);

test('a valid reset changes the password, revokes all old tokens and consumes the reset token', function () {
    $user = User::factory()->create();
    $user->createToken('first');
    $user->createToken('second');
    $payload = [
        'email' => $user->email,
        'token' => Password::broker()->createToken($user),
        'password' => 'New-passphrase-123',
        'password_confirmation' => 'New-passphrase-123',
    ];

    $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk();

    expect(Hash::check($payload['password'], $user->refresh()->password))->toBeTrue();
    expect($user->tokens()->count())->toBe(0);
    $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable();
});

test('wrong, expired and unknown account reset requests have the same response', function () {
    $user = User::factory()->create();
    $token = Password::broker()->createToken($user);
    $payload = [
        'email' => $user->email,
        'token' => 'wrong-token',
        'password' => 'New-passphrase-123',
        'password_confirmation' => 'New-passphrase-123',
    ];

    $invalid = $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable();
    $this->postJson('/api/v1/auth/reset-password', [...$payload, 'email' => 'missing@example.test'])
        ->assertUnprocessable()->assertExactJson($invalid->json());

    $this->travel(61)->minutes();
    $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => $token])
        ->assertUnprocessable()->assertExactJson($invalid->json());
});
