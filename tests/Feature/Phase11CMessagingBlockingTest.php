<?php

use App\Models\Conversation;
use App\Models\Course;
use App\Models\User;
use App\Services\Messaging\BlockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('user cannot start direct conversation if they blocked recipient', function () {
    $userA = User::factory()->create(['name' => 'User A']);
    $userB = User::factory()->create(['name' => 'User B']);

    $course = Course::factory()->create();
    $course->students()->attach([$userA->id, $userB->id]);

    // A blocks B
    $blockService = app(BlockService::class);
    $blockService->blockUser($userA, $userB);

    $response = $this->actingAs($userA)->postJson('/api/v1/conversations', [
        'recipient_id' => $userB->id,
    ]);

    $response->assertStatus(403)
        ->assertJsonFragment(['message' => 'Messaging between these users is blocked.']);
});

test('user cannot start direct conversation if recipient blocked them', function () {
    $userA = User::factory()->create(['name' => 'User A']);
    $userB = User::factory()->create(['name' => 'User B']);

    $course = Course::factory()->create();
    $course->students()->attach([$userA->id, $userB->id]);

    // B blocks A
    $blockService = app(BlockService::class);
    $blockService->blockUser($userB, $userA);

    $response = $this->actingAs($userA)->postJson('/api/v1/conversations', [
        'recipient_id' => $userB->id,
    ]);

    $response->assertStatus(403)
        ->assertJsonFragment(['message' => 'Messaging between these users is blocked.']);
});

test('user cannot send message in direct conversation if blocker relationship exists', function () {
    $userA = User::factory()->create(['name' => 'User A']);
    $userB = User::factory()->create(['name' => 'User B']);

    $course = Course::factory()->create();
    $course->students()->attach([$userA->id, $userB->id]);

    // Start direct conversation before block
    $conversationResponse = $this->actingAs($userA)->postJson('/api/v1/conversations', [
        'recipient_id' => $userB->id,
    ]);
    $conversationId = $conversationResponse->json('data.id');

    // A blocks B
    $blockService = app(BlockService::class);
    $blockService->blockUser($userA, $userB);

    // A tries sending message to B
    $this->actingAs($userA)->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Hello B',
    ])->assertStatus(403)
      ->assertJsonFragment(['message' => 'Messaging between these users is blocked.']);

    // B tries sending message to A
    $this->actingAs($userB)->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Hello A',
    ])->assertStatus(403)
      ->assertJsonFragment(['message' => 'Messaging between these users is blocked.']);
});

test('blocked user disappears from user search in both directions', function () {
    $userA = User::factory()->create(['name' => 'Alice Smith', 'email' => 'alice@example.com']);
    $userB = User::factory()->create(['name' => 'Bob Jones', 'email' => 'bob@example.com']);

    $course = Course::factory()->create();
    $course->students()->attach([$userA->id, $userB->id]);

    // A blocks B
    $blockService = app(BlockService::class);
    $blockService->blockUser($userA, $userB);

    // A searches Bob -> missing
    $responseA = $this->actingAs($userA)->getJson('/api/v1/users/search?q=bob');
    $responseA->assertStatus(200)
        ->assertJsonMissing(['email' => 'bob@example.com']);

    // B searches Alice -> missing
    $responseB = $this->actingAs($userB)->getJson('/api/v1/users/search?q=alice');
    $responseB->assertStatus(200)
        ->assertJsonMissing(['email' => 'alice@example.com']);
});

test('unblocking restores direct messaging capability', function () {
    $userA = User::factory()->create(['name' => 'User A']);
    $userB = User::factory()->create(['name' => 'User B']);

    $course = Course::factory()->create();
    $course->students()->attach([$userA->id, $userB->id]);

    $blockService = app(BlockService::class);
    $blockService->blockUser($userA, $userB);

    // Unblock
    $this->actingAs($userA)->deleteJson("/api/v1/users/{$userB->id}/block")
        ->assertStatus(200);

    // Can now create conversation
    $response = $this->actingAs($userA)->postJson('/api/v1/conversations', [
        'recipient_id' => $userB->id,
    ]);

    $response->assertStatus(201);
});
