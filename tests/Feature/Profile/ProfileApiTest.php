<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'student']);
});

test('user can retrieve profile via GET /api/v1/profile', function () {
    $user = User::factory()->create(['name' => 'Alice Student']);
    $user->assignRole('student');
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/profile');

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Alice Student')
        ->assertJsonPath('data.email', $user->email);
});

test('user can update profile and name via PUT /api/v1/profile', function () {
    $user = User::factory()->create(['name' => 'Bob Student']);
    $user->assignRole('student');
    Sanctum::actingAs($user);

    $response = $this->putJson('/api/v1/profile', [
        'name' => 'Bob Updated',
        'institution' => 'Tech University',
        'department' => 'Computer Science',
        'bio' => 'Passionate about AI and web applications.',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Bob Updated')
        ->assertJsonPath('data.profile.institution', 'Tech University')
        ->assertJsonPath('data.profile.department', 'Computer Science')
        ->assertJsonPath('data.profile.bio', 'Passionate about AI and web applications.');

    $user->refresh();
    expect($user->name)->toBe('Bob Updated');
    expect($user->profile->institution)->toBe('Tech University');
});

test('unauthenticated users cannot access or update profile endpoints', function () {
    $this->getJson('/api/v1/profile')->assertStatus(401);
    $this->putJson('/api/v1/profile', ['name' => 'Attacker'])->assertStatus(401);
});

test('profile update ignores privilege escalation payloads and sensitive user attributes', function () {
    Role::firstOrCreate(['name' => 'admin']);

    $user = User::factory()->create(['name' => 'Normal Student']);
    $user->assignRole('student');
    Sanctum::actingAs($user);

    $response = $this->putJson('/api/v1/profile', [
        'bio' => 'Legitimate bio update',
        'role' => 'admin',
        'roles' => ['admin'],
        'permissions' => ['*'],
        'is_admin' => true,
        'email_verified_at' => now()->toIso8601String(),
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.profile.bio', 'Legitimate bio update');

    $user->refresh();
    expect($user->hasRole('student'))->toBeTrue();
    expect($user->hasRole('admin'))->toBeFalse();
});
