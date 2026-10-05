<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->registerPermissions(app(Gate::class));

        foreach (['admin', 'teacher', 'student'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
    }

    public function test_settings_page_uses_authenticated_user(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);
        $user->profile()->create(['institution' => 'Analytical Engine U']);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('Ada Lovelace');
        $response->assertSee('Analytical Engine U');
    }

    public function test_profile_update_persists_general_and_optional_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'institution' => 'US Navy',
            'department' => 'Mathematics',
            'bio' => 'Compiler pioneer.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Profile updated successfully.');

        $user->refresh();
        expect($user->name)->toBe('Grace Hopper');
        expect($user->email)->toBe('grace@example.com');
        expect($user->profile->institution)->toBe('US Navy');
        expect($user->profile->department)->toBe('Mathematics');
        expect($user->profile->bio)->toBe('Compiler pioneer.');
    }

    public function test_profile_duplicate_email_is_rejected_and_old_input_preserved(): void
    {
        $other = User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('profile.edit'))->put(route('profile.update'), [
            'name' => 'New Name',
            'email' => 'taken@example.com',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHasErrors('email');
        $response->assertSessionHasInput('name', 'New Name');
        expect($user->fresh()->email)->not->toBe('taken@example.com');
    }

    public function test_password_update_requires_current_password_and_confirms(): void
    {
        $user = User::factory()->create(['password' => 'current-password-123']);

        $bad = $this->actingAs($user)->from(route('profile.edit'))->put(route('profile.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);
        $bad->assertSessionHasErrors('current_password');
        expect(Hash::check('current-password-123', $user->fresh()->password))->toBeTrue();

        $good = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'current-password-123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);
        $good->assertRedirect();
        $good->assertSessionHas('status', 'Password updated successfully.');
        expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
    }
}
