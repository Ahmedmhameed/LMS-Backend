<?php

use App\Models\Announcement;
use App\Models\Course;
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

    $this->courseA = Course::create([
        'name' => 'Course A',
        'teacher_id' => $this->teacherA->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->courseA->students()->attach($this->studentA->id);
});

test('teacher can create and publish announcement for owned course', function () {
    $response = $this->actingAs($this->teacherA)->postJson("/api/v1/courses/{$this->courseA->id}/announcements", [
        'title' => 'Exam Schedule',
        'body' => 'Final exams start next Monday.',
        'status' => 'published',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.title', 'Exam Schedule');

    $this->assertDatabaseHas('announcements', [
        'course_id' => $this->courseA->id,
        'title' => 'Exam Schedule',
    ]);
});

test('teacher B cannot post announcement to teacher A course', function () {
    $response = $this->actingAs($this->teacherB)->postJson("/api/v1/courses/{$this->courseA->id}/announcements", [
        'title' => 'Malicious Announcement',
        'body' => 'Test body',
    ]);

    $response->assertStatus(403);
});

test('student can mark announcement as read', function () {
    $announcement = Announcement::create([
        'course_id' => $this->courseA->id,
        'author_id' => $this->teacherA->id,
        'title' => 'Midterm Review',
        'body' => 'Review sessions tomorrow.',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->actingAs($this->studentA)->postJson("/api/v1/announcements/{$announcement->id}/read")
        ->assertStatus(200)
        ->assertJsonPath('message', 'Announcement marked as read.');

    $this->assertDatabaseHas('announcement_reads', [
        'announcement_id' => $announcement->id,
        'student_id' => $this->studentA->id,
    ]);
});
