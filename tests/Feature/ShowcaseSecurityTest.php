<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('accepts a login token before expiry and rejects it after expiry', function () {
    config(['demo.enabled' => true, 'mail.default' => 'log', 'sanctum.expiration' => 1440]);
    $path = sys_get_temp_dir().'/moodls-test-'.Str::uuid();
    Carbon::setTestNow(now());

    try {
        expect(Artisan::call('demo:seed', ['--password-file' => $path, '--no-interaction' => true]))->toBe(0);
        $credentials = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            [$email, $password] = explode("\t", $line, 2);
            $credentials[$email] = $password;
        }

        expect($credentials)->toHaveCount(8);
        expect(array_unique($credentials))->toHaveCount(8);
        expect(fileperms($path) & 0777)->toBe(0600);
        foreach ($credentials as $email => $password) {
            expect(strlen($password))->toBe(16);
            expect(Hash::check($password, User::where('email', $email)->firstOrFail()->password))->toBeTrue();
            expect(Artisan::output())->not->toContain($password, $email);
        }

        $email = 'admin1@example.test';
        $token = $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $credentials[$email]])
            ->assertOk()->assertJsonStructure(['token'])->json('token');
        $this->app['session']->flush();
        Auth::forgetGuards();

        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])
            ->assertOk()->assertJsonPath('data.email', $email);

        Carbon::setTestNow(now()->addMinutes(1441));
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])
            ->assertUnauthorized();
    } finally {
        Carbon::setTestNow();
        if (is_file($path)) {
            unlink($path);
        }
    }
});

it('suppresses non-interactive output and rotates demo passwords on reseed', function () {
    config(['demo.enabled' => true, 'mail.default' => 'log']);
    $path = sys_get_temp_dir().'/moodls-test-'.Str::uuid();
    $secondPath = $path.'-second';

    try {
        expect(Artisan::call('demo:seed', ['--no-interaction' => true]))->toBe(0);
        expect(Artisan::output())->not->toContain('@example.test');
        expect(User::count())->toBe(8);
        expect(Artisan::call('demo:seed', ['--password-file' => $path]))->toBe(0);
        expect(Artisan::call('demo:seed', ['--password-file' => $path]))->toBe(1);

        $hash = User::where('email', 'admin1@example.test')->firstOrFail()->password;
        expect(Artisan::call('demo:seed', ['--password-file' => $secondPath]))->toBe(0);
        $account = User::where('email', 'admin1@example.test')->firstOrFail();
        expect($account->password)->not->toBe($hash);
        expect(User::count())->toBe(8);
        expect(file($path))->not->toBe(file($secondPath));
    } finally {
        foreach ([$path, $secondPath] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
});
