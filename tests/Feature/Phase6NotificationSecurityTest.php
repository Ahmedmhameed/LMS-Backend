<?php

use App\Models\Course;
use App\Models\Forum;
use App\Models\ForumThread;
use App\Models\User;
use App\Notifications\ForumReplyNotification;
use App\Notifications\MentionNotification;
use App\Notifications\NewMessageNotification;
use App\Services\Discussion\ForumService;
use App\Services\Messaging\MessagingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('teacher');

    $this->student1 = User::factory()->create(['name' => 'Alice']);
    $this->student1->assignRole('student');

    $this->student2 = User::factory()->create(['name' => 'Bob']);
    $this->student2->assignRole('student');

    $this->course = Course::create([
        'name' => 'Physics 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach([$this->student1->id, $this->student2->id]);

    $this->forum = Forum::create([
        'course_id' => $this->course->id,
        'title' => 'Physics Discussions',
    ]);
});

test('replying to a thread dispatches ForumReplyNotification to thread author', function () {
    Notification::fake();

    $forumService = app(ForumService::class);
    $thread = $forumService->createThread($this->forum, $this->student1, [
        'title' => 'Momentum question',
        'body' => 'What is p = mv?',
    ]);

    // Student 2 replies
    $forumService->replyToThread($thread, $this->student2, 'Momentum is mass times velocity.');

    Notification::assertSentTo($this->student1, ForumReplyNotification::class);
    Notification::assertNotSentTo($this->student2, ForumReplyNotification::class);
});

test('mentioning a student sends MentionNotification', function () {
    Notification::fake();

    $forumService = app(ForumService::class);
    $thread = $forumService->createThread($this->forum, $this->student1, [
        'title' => 'Hey @Bob check this out',
        'body' => 'Hey @Bob what do you think?',
    ]);

    Notification::assertSentTo($this->student2, MentionNotification::class);
    Notification::assertNotSentTo($this->student1, MentionNotification::class);
});

test('sending direct message dispatches NewMessageNotification', function () {
    Notification::fake();

    $messagingService = app(MessagingService::class);
    $conversation = $messagingService->startDirectConversation($this->student1, $this->teacher, $this->course);

    $messagingService->sendMessage($conversation, $this->student1, 'Hi Professor!');

    Notification::assertSentTo($this->teacher, NewMessageNotification::class);
    Notification::assertNotSentTo($this->student1, NewMessageNotification::class);
});
