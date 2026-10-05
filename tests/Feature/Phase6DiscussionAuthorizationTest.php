<?php

use App\Models\Course;
use App\Models\Forum;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->teacherA = User::factory()->create();
    $this->teacherA->assignRole('teacher');

    $this->teacherB = User::factory()->create();
    $this->teacherB->assignRole('teacher');

    $this->studentA = User::factory()->create();
    $this->studentA->assignRole('student');

    $this->studentB = User::factory()->create();
    $this->studentB->assignRole('student');

    $this->courseA = Course::create([
        'name' => 'Course A',
        'teacher_id' => $this->teacherA->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->courseA->students()->attach($this->studentA->id);

    $this->forumA = Forum::create([
        'course_id' => $this->courseA->id,
        'title' => 'General Q&A',
    ]);
});

test('enrolled student can create discussion thread and reply', function () {
    $response = $this->actingAs($this->studentA)->postJson("/api/v1/forums/{$this->forumA->id}/threads", [
        'title' => 'How to solve limits?',
        'body' => 'Can anyone explain theorem 1.2?',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.title', 'How to solve limits?');

    $threadId = $response->json('data.id');

    $replyResponse = $this->actingAs($this->studentA)->postJson("/api/v1/threads/{$threadId}/posts", [
        'body' => 'Nevermind, solved it!',
    ]);

    $replyResponse->assertStatus(201);
});

test('non enrolled student B cannot create thread or reply in Course A forum', function () {
    $response = $this->actingAs($this->studentB)->postJson("/api/v1/forums/{$this->forumA->id}/threads", [
        'title' => 'Unauthorized Thread',
        'body' => 'Testing BOLA',
    ]);

    $response->assertStatus(403);
});

test('teacher B cannot moderate thread in teacher A course', function () {
    $thread = ForumThread::create([
        'forum_id' => $this->forumA->id,
        'author_id' => $this->studentA->id,
        'title' => 'Calculus Help',
        'body' => 'Need help',
    ]);

    // Teacher B tries to lock Teacher A's course thread
    $this->actingAs($this->teacherB)->postJson("/api/v1/threads/{$thread->id}/lock")
        ->assertStatus(403);

    // Teacher A locks thread successfully
    $this->actingAs($this->teacherA)->postJson("/api/v1/threads/{$thread->id}/lock")
        ->assertStatus(200);
});

test('student B cannot modify or delete student A reply', function () {
    $thread = ForumThread::create([
        'forum_id' => $this->forumA->id,
        'author_id' => $this->studentA->id,
        'title' => 'Calculus Help',
        'body' => 'Need help',
    ]);

    $post = ForumPost::create([
        'thread_id' => $thread->id,
        'author_id' => $this->studentA->id,
        'body' => 'Student A reply',
    ]);

    $this->actingAs($this->studentB)->putJson("/api/v1/posts/{$post->id}", [
        'body' => 'Tampered text',
    ])->assertStatus(403);

    $this->actingAs($this->studentB)->deleteJson("/api/v1/posts/{$post->id}")
        ->assertStatus(403);
});

test('locked thread rejects reply attempts', function () {
    $thread = ForumThread::create([
        'forum_id' => $this->forumA->id,
        'author_id' => $this->studentA->id,
        'title' => 'Locked Thread',
        'body' => 'No more replies',
        'is_locked' => true,
    ]);

    $this->actingAs($this->studentA)->postJson("/api/v1/threads/{$thread->id}/posts", [
        'body' => 'Posting into locked thread',
    ])->assertStatus(403);
});
