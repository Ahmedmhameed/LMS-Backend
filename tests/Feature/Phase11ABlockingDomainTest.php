<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase11ABlockingDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_block_another_user()
    {
        $blocker = User::factory()->create();
        $blocked = User::factory()->create();

        $response = $this->actingAs($blocker)->postJson("/api/v1/users/{$blocked->id}/block");

        $response->assertStatus(201);
        $this->assertDatabaseHas('user_blocks', [
            'blocker_id' => $blocker->id,
            'blocked_id' => $blocked->id,
        ]);
    }

    public function test_user_cannot_block_themselves()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson("/api/v1/users/{$user->id}/block");

        $response->assertStatus(403);
        $this->assertDatabaseMissing('user_blocks', [
            'blocker_id' => $user->id,
            'blocked_id' => $user->id,
        ]);
    }

    public function test_blocking_same_user_twice_does_not_create_duplicates()
    {
        $blocker = User::factory()->create();
        $blocked = User::factory()->create();

        $this->actingAs($blocker)->postJson("/api/v1/users/{$blocked->id}/block")->assertStatus(201);
        $this->actingAs($blocker)->postJson("/api/v1/users/{$blocked->id}/block")->assertStatus(201);

        $this->assertEquals(1, UserBlock::where('blocker_id', $blocker->id)->where('blocked_id', $blocked->id)->count());
    }

    public function test_blocking_is_directional()
    {
        $blocker = User::factory()->create();
        $blocked = User::factory()->create();

        $this->actingAs($blocker)->postJson("/api/v1/users/{$blocked->id}/block")->assertStatus(201);

        $this->assertDatabaseHas('user_blocks', [
            'blocker_id' => $blocker->id,
            'blocked_id' => $blocked->id,
        ]);

        $this->assertDatabaseMissing('user_blocks', [
            'blocker_id' => $blocked->id,
            'blocked_id' => $blocker->id,
        ]);
    }

    public function test_user_can_remove_their_own_block()
    {
        $blocker = User::factory()->create();
        $blocked = User::factory()->create();

        $this->actingAs($blocker)->postJson("/api/v1/users/{$blocked->id}/block")->assertStatus(201);
        $this->actingAs($blocker)->deleteJson("/api/v1/users/{$blocked->id}/block")->assertStatus(200);

        $this->assertDatabaseMissing('user_blocks', [
            'blocker_id' => $blocker->id,
            'blocked_id' => $blocked->id,
        ]);
    }

    public function test_user_cannot_remove_someone_elses_block()
    {
        $blockerA = User::factory()->create();
        $blockerB = User::factory()->create();
        $blocked = User::factory()->create();

        $this->actingAs($blockerA)->postJson("/api/v1/users/{$blocked->id}/block")->assertStatus(201);

        // Blocker B attempts to unblock on behalf of Blocker A
        // Wait, the endpoint uses the authenticated user as the blocker, so calling DELETE /users/blocked/block as B
        // will just remove B's block of blocked, leaving A's block intact.
        $this->actingAs($blockerB)->deleteJson("/api/v1/users/{$blocked->id}/block")->assertStatus(200);

        $this->assertDatabaseHas('user_blocks', [
            'blocker_id' => $blockerA->id,
            'blocked_id' => $blocked->id,
        ]);
    }

    public function test_invalid_target_user_is_rejected()
    {
        $blocker = User::factory()->create();

        $response = $this->actingAs($blocker)->postJson("/api/v1/users/99999/block");
        $response->assertStatus(404);
    }

    public function test_unauthenticated_requests_are_rejected()
    {
        $blocked = User::factory()->create();

        $this->postJson("/api/v1/users/{$blocked->id}/block")->assertStatus(401);
        $this->deleteJson("/api/v1/users/{$blocked->id}/block")->assertStatus(401);
    }
}
