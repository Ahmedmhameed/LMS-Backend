<?php

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseEvent;
use App\Models\Forum;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Resource;
use App\Models\Topic;
use App\Models\User;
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

    $this->student = User::factory()->create();
    $this->student->assignRole('student');

    $this->otherStudent = User::factory()->create();
    $this->otherStudent->assignRole('student');

    $this->course = Course::create([
        'name' => 'Physics 101',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->course->students()->attach($this->student->id);
});

test('activity completion and course progress calculation works', function () {
    $module = Module::create([
        'course_id' => $this->course->id,
        'title' => 'Mechanics',
        'order' => 1,
    ]);

    $resource1 = Resource::create([
        'module_id' => $module->id,
        'title' => 'Syllabus PDF',
        'type' => 'file',
        'file_name' => 'syllabus.pdf',
        'is_required' => true,
    ]);

    $resource2 = Resource::create([
        'module_id' => $module->id,
        'title' => 'Optional Video',
        'type' => 'url',
        'external_url' => 'https://example.com/video',
        'is_required' => false,
    ]);

    // Student views resource 1 -> triggers completion
    $this->actingAs($this->student, 'sanctum')
        ->getJson("/api/v1/resources/{$resource1->id}")
        ->assertStatus(200);

    // Get course progress
    $progressRes = $this->actingAs($this->student, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/progress");

    $progressRes->assertStatus(200)
        ->assertJsonPath('data.completed_count', 1)
        ->assertJsonPath('data.required_count', 1)
        ->assertJsonPath('data.progress_percent', 100);

    // Teacher progress monitoring
    $teacherProgressRes = $this->actingAs($this->teacher, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/progress/students");

    $teacherProgressRes->assertStatus(200)
        ->assertJsonPath('data.0.student_id', $this->student->id)
        ->assertJsonPath('data.0.progress_percent', 100);
});

test('announcements publishing, draft privacy, and read tracking work', function () {
    // Teacher creates published announcement
    $res = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/announcements", [
            'title' => 'Exam Schedule Update',
            'body' => 'Final exam is next Friday.',
            'status' => 'published',
        ]);

    $res->assertStatus(201)
        ->assertJsonPath('data.title', 'Exam Schedule Update');

    $announcementId = $res->json('data.id');

    // Teacher creates draft announcement
    $draftRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/announcements", [
            'title' => 'Draft Announcement',
            'body' => 'Secret information',
            'status' => 'draft',
        ]);

    $draftRes->assertStatus(201);

    // Student fetches announcements -> gets only published
    $studentAnnounceRes = $this->actingAs($this->student, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/announcements");

    $studentAnnounceRes->assertStatus(200);
    expect(count($studentAnnounceRes->json('data')))->toBe(1);
    expect($studentAnnounceRes->json('data.0.title'))->toBe('Exam Schedule Update');

    // Student marks announcement as read
    $readRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/announcements/{$announcementId}/read");

    $readRes->assertStatus(200);
});

test('forum thread creation, replies, locked thread, and moderation work', function () {
    // Teacher creates forum
    $forumRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/forums", [
            'title' => 'General Q&A',
            'description' => 'Ask any question regarding course material',
        ]);

    $forumRes->assertStatus(201);
    $forumId = $forumRes->json('data.id');

    // Student creates thread
    $threadRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/forums/{$forumId}/threads", [
            'title' => 'Question about Homework 1',
            'body' => 'How do we solve Problem 3?',
        ]);

    $threadRes->assertStatus(201);
    $threadId = $threadRes->json('data.id');

    // Student posts reply
    $replyRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/threads/{$threadId}/posts", [
            'body' => 'Never mind, I solved it!',
        ]);

    $replyRes->assertStatus(201);

    // Teacher locks thread
    $lockRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/threads/{$threadId}/lock");

    $lockRes->assertStatus(200)
        ->assertJsonPath('data.is_locked', true);

    // Student tries to reply to locked thread -> rejected with 403
    $lockedReplyRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/threads/{$threadId}/posts", [
            'body' => 'Can I still comment?',
        ]);

    $lockedReplyRes->assertStatus(403);
});

test('calendar aggregates assignments, quizzes, announcements, and custom events', function () {
    // Create assignment with due date
    Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Homework 1',
        'due_at' => now()->addDays(2),
        'status' => 'published',
    ]);

    // Teacher creates custom course event
    $eventRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/events", [
            'title' => 'Live Review Session',
            'description' => 'Zoom review meeting',
            'starts_at' => now()->addDays(3)->toIso8601String(),
        ]);

    $eventRes->assertStatus(201);

    // Student fetches calendar
    $calendarRes = $this->actingAs($this->student, 'sanctum')
        ->getJson("/api/v1/calendar");

    $calendarRes->assertStatus(200);
    expect(count($calendarRes->json('data')))->toBeGreaterThanOrEqual(2);
});

test('notifications listing and mark read endpoints work with isolation', function () {
    // Student receives notification
    $this->student->notify(new \App\Notifications\NewAnnouncementNotification(
        Announcement::create([
            'course_id' => $this->course->id,
            'author_id' => $this->teacher->id,
            'title' => 'Important Notice',
            'body' => 'Class is cancelled tomorrow.',
            'status' => 'published',
        ])
    ));

    // Student fetches notifications
    $notifRes = $this->actingAs($this->student, 'sanctum')
        ->getJson('/api/v1/notifications');

    $notifRes->assertStatus(200)
        ->assertJsonPath('meta.unread_count', 1);

    $notifId = $notifRes->json('data.0.id');

    // Other student tries to mark Student A notification read -> 404/403 isolation
    $otherReadRes = $this->actingAs($this->otherStudent, 'sanctum')
        ->postJson("/api/v1/notifications/{$notifId}/read");

    $otherReadRes->assertStatus(404);

    // Student A marks notification read
    $markReadRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/notifications/{$notifId}/read");

    $markReadRes->assertStatus(200);
});
