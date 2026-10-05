<?php

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\Forum;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Models\Message;
use App\Models\Submission;
use App\Models\User;
use App\Http\Resources\NotificationResource;
use App\Notifications\AssignmentGradedNotification;
use App\Notifications\ExtensionGrantedNotification;
use App\Notifications\ForumReplyNotification;
use App\Notifications\GradesReleasedNotification;
use App\Notifications\MentionNotification;
use App\Notifications\NewAnnouncementNotification;
use App\Notifications\NewMessageNotification;
use App\Notifications\NewSubmissionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('teacher');

    $this->student = User::factory()->create();
    $this->student->assignRole('student');

    $this->course = Course::create([
        'name' => 'Physics 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach([$this->student->id]);

    $this->assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Lab Report 1',
        'status' => 'published',
    ]);

    $this->submission = Submission::create([
        'assignment_id' => $this->assignment->id,
        'student_id' => $this->student->id,
        'status' => 'submitted',
    ]);
});

test('NewSubmissionNotification implements unified contract with type title message and url', function () {
    $notification = new NewSubmissionNotification($this->submission);
    $data = $notification->toArray($this->teacher);

    expect($data)->toHaveKeys(['type', 'title', 'message', 'url', 'submission_id', 'assignment_id'])
        ->and($data['type'])->toBe('new_submission')
        ->and($data['title'])->toBe('New Submission Received')
        ->and($data['url'])->toBe("/submissions/{$this->submission->id}/review")
        ->and($data['message'])->toContain('Lab Report 1');
});

test('GradesReleasedNotification implements unified contract with type title message and url', function () {
    $notification = new GradesReleasedNotification($this->submission);
    $data = $notification->toArray($this->student);

    expect($data)->toHaveKeys(['type', 'title', 'message', 'url', 'submission_id', 'assignment_id'])
        ->and($data['type'])->toBe('grades_released')
        ->and($data['title'])->toBe('Grades Released')
        ->and($data['url'])->toBe("/submissions/{$this->submission->id}/results")
        ->and($data['message'])->toContain('Lab Report 1');
});

test('NewAnnouncementNotification implements unified contract with type title message and url', function () {
    $announcement = Announcement::create([
        'course_id' => $this->course->id,
        'author_id' => $this->teacher->id,
        'title' => 'Exam Schedule',
        'body' => 'Exam is next Monday.',
        'status' => 'published',
    ]);

    $notification = new NewAnnouncementNotification($announcement);
    $data = $notification->toArray($this->student);

    expect($data)->toHaveKeys(['type', 'title', 'message', 'url'])
        ->and($data['type'])->toBe('new_announcement')
        ->and($data['title'])->toBe('New Announcement')
        ->and($data['url'])->toBe("/courses/{$this->course->id}")
        ->and($data['message'])->toContain('Exam Schedule');
});

test('all notification classes adhere to standard schema contract', function () {
    $announcement = Announcement::create([
        'course_id' => $this->course->id,
        'author_id' => $this->teacher->id,
        'title' => 'Test Announcement',
        'body' => 'Body text',
        'status' => 'published',
    ]);
    $extension = AssignmentExtension::create([
        'assignment_id' => $this->assignment->id,
        'student_id' => $this->student->id,
        'extended_due_at' => now()->addDays(2),
        'created_by' => $this->teacher->id,
    ]);
    $forum = Forum::create(['course_id' => $this->course->id, 'title' => 'General']);
    $thread = ForumThread::create(['forum_id' => $forum->id, 'author_id' => $this->student->id, 'title' => 'Topic 1', 'body' => 'Text']);
    $post = ForumPost::create(['thread_id' => $thread->id, 'author_id' => $this->teacher->id, 'body' => 'Reply']);
    $conversation = \App\Models\Conversation::create([
        'course_id' => $this->course->id,
        'type' => 'direct',
        'created_by' => $this->teacher->id,
    ]);
    $message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $this->teacher->id,
        'body' => 'Hello',
    ]);

    $notifications = [
        new AssignmentGradedNotification($this->submission),
        new ExtensionGrantedNotification($extension),
        new ForumReplyNotification($post),
        new GradesReleasedNotification($this->submission),
        new MentionNotification($this->teacher, 'thread', 'Topic 1', '/threads/1'),
        new NewAnnouncementNotification($announcement),
        new NewMessageNotification($message),
        new NewSubmissionNotification($this->submission),
    ];

    foreach ($notifications as $notification) {
        $data = $notification->toArray($this->student);
        expect($data)->toHaveKeys(['type', 'title', 'message', 'url'])
            ->and($data['type'])->toBeString()
            ->and($data['title'])->toBeString()
            ->and($data['message'])->toBeString();
    }
});

test('NotificationResource normalizes legacy database notifications with body field', function () {
    $dbNotification = new DatabaseNotification([
        'id' => '00000000-0000-0000-0000-000000000001',
        'type' => 'App\Notifications\GradesReleasedNotification',
        'notifiable_type' => User::class,
        'notifiable_id' => $this->student->id,
        'data' => [
            'title' => 'Legacy Grade',
            'body' => 'Legacy body message',
        ],
        'created_at' => now(),
    ]);

    $resource = (new NotificationResource($dbNotification))->toArray(request());

    expect($resource['message'])->toBe('Legacy body message')
        ->and($resource['message'])->toBeString()
        ->and($resource['title'])->toBe('Legacy Grade')
        ->and($resource['url'])->toBeNull();
});

test('NotificationResource never passes raw object in message', function () {
    $dbNotification = new DatabaseNotification([
        'id' => '00000000-0000-0000-0000-000000000002',
        'type' => 'App\Notifications\CustomNotification',
        'notifiable_type' => User::class,
        'notifiable_id' => $this->student->id,
        'data' => [
            'nested_object' => ['foo' => 'bar'],
        ],
        'created_at' => now(),
    ]);

    $resource = (new NotificationResource($dbNotification))->toArray(request());

    expect($resource['message'])->toBeString();
});

test('markAsRead updates notification state via API', function () {
    $this->student->notify(new AssignmentGradedNotification($this->submission));
    $notification = $this->student->notifications()->first();

    $response = $this->actingAs($this->student)->postJson("/api/v1/notifications/{$notification->id}/read");
    $response->assertStatus(200);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('markAllAsRead updates all unread notifications in database', function () {
    $this->student->notify(new AssignmentGradedNotification($this->submission));
    $this->student->notify(new MentionNotification($this->teacher, 'thread', 'Topic 1', '/threads/1'));

    expect($this->student->unreadNotifications()->count())->toBe(2);

    $response = $this->actingAs($this->student)->postJson('/api/v1/notifications/read-all');
    $response->assertStatus(200);

    expect($this->student->unreadNotifications()->count())->toBe(0);
});
