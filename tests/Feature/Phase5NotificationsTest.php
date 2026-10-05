<?php

use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\AssignmentGradedNotification;
use App\Notifications\ExtensionGrantedNotification;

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

    $this->student1 = User::factory()->create();
    $this->student1->assignRole('student');

    $this->student2 = User::factory()->create();
    $this->student2->assignRole('student');

    $this->course = Course::create([
        'name' => 'Math 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach([$this->student1->id, $this->student2->id]);
});

test('granting an extension sends notification to the target student', function () {
    Notification::fake();

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Calculus Test',
        'status' => 'published',
    ]);

    $this->actingAs($this->teacher)->postJson("/api/v1/assignments/{$assignment->id}/extensions", [
        'student_id' => $this->student1->id,
        'extended_due_at' => now()->addDays(3)->toIso8601String(),
    ])->assertStatus(201);

    Notification::assertSentTo($this->student1, ExtensionGrantedNotification::class);
    Notification::assertNotSentTo($this->student2, ExtensionGrantedNotification::class);
});

test('student cannot access another student notifications', function () {
    $this->student1->notify(new \App\Notifications\NewAnnouncementNotification(
        \App\Models\Announcement::create([
            'course_id' => $this->course->id,
            'author_id' => $this->teacher->id,
            'title' => 'Welcome',
            'body' => 'Welcome to Math 101',
            'status' => 'published',
        ])
    ));

    $notificationId = $this->student1->notifications()->first()->id;

    // Student 2 attempts to mark Student 1's notification as read
    $response = $this->actingAs($this->student2)->postJson("/api/v1/notifications/{$notificationId}/read");
    $response->assertStatus(404);
});
