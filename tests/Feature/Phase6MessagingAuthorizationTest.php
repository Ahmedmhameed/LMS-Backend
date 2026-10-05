<?php

use App\Models\Conversation;
use App\Models\Course;
use App\Models\User;
use App\Services\Messaging\MessagingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('teacher');

    $this->studentA = User::factory()->create();
    $this->studentA->assignRole('student');

    $this->studentB = User::factory()->create();
    $this->studentB->assignRole('student');

    $this->unrelatedUser = User::factory()->create();
    $this->unrelatedUser->assignRole('student');

    $this->course = Course::create([
        'name' => 'Biology 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach([$this->studentA->id, $this->studentB->id]);
});

test('student can start direct conversation with course teacher', function () {
    $response = $this->actingAs($this->studentA)->postJson('/api/v1/conversations', [
        'recipient_id' => $this->teacher->id,
        'course_id' => $this->course->id,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.type', 'direct');

    $conversationId = $response->json('data.id');

    // Student A sends message
    $msgResponse = $this->actingAs($this->studentA)->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Hello Professor, I have a question.',
    ]);

    $msgResponse->assertStatus(201)
        ->assertJsonPath('data.body', 'Hello Professor, I have a question.');
});

test('student cannot start direct message with non associated user', function () {
    $response = $this->actingAs($this->studentA)->postJson('/api/v1/conversations', [
        'recipient_id' => $this->unrelatedUser->id,
    ]);

    $response->assertStatus(403);
});

test('student B cannot view or send message in student A conversation (BOLA test)', function () {
    $messagingService = app(MessagingService::class);
    $conversation = $messagingService->startDirectConversation($this->studentA, $this->teacher, $this->course);

    // Student B attempts to access Student A's conversation messages
    $this->actingAs($this->studentB)->getJson("/api/v1/conversations/{$conversation->id}/messages")
        ->assertStatus(403);

    // Student B attempts to send message into Student A's conversation
    $this->actingAs($this->studentB)->postJson("/api/v1/conversations/{$conversation->id}/messages", [
        'body' => 'Malicious message insertion',
    ])->assertStatus(403);
});

test('unread message count tracks unread messages accurately', function () {
    $messagingService = app(MessagingService::class);
    $conversation = $messagingService->startDirectConversation($this->studentA, $this->teacher, $this->course);

    // Initial unread count for teacher should be 0
    expect($messagingService->getUnreadCount($this->teacher))->toBe(0);

    // Student A sends a message
    $messagingService->sendMessage($conversation, $this->studentA, 'First message');

    // Teacher unread count should now be 1
    expect($messagingService->getUnreadCount($this->teacher))->toBe(1);

    // Teacher marks conversation read
    $messagingService->markAsRead($conversation, $this->teacher);

    // Teacher unread count returns to 0
    expect($messagingService->getUnreadCount($this->teacher))->toBe(0);
});
