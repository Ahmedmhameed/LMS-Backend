<?php

use App\Models\ActivityCompletion;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\Resource;
use App\Models\User;
use App\Services\Progress\ActivityCompletionService;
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

    $this->course = Course::create([
        'name' => 'Physics 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach($this->student->id);
});

test('calculate course progress returns correct completion percentage and module breakdown', function () {
    $module = Module::create([
        'course_id' => $this->course->id,
        'title' => 'Kinematics',
    ]);

    $resource1 = Resource::create([
        'module_id' => $module->id,
        'title' => 'Lecture Notes 1',
        'type' => 'file',
        'is_required' => true,
        'is_visible' => true,
    ]);

    $resource2 = Resource::create([
        'module_id' => $module->id,
        'title' => 'Lecture Notes 2',
        'type' => 'file',
        'is_required' => true,
        'is_visible' => true,
    ]);

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Homework 1',
        'status' => 'published',
    ]);

    $service = app(ActivityCompletionService::class);

    // Initial state: 0 completed out of 3 required items
    $progressBefore = $service->calculateCourseProgress($this->course, $this->student);
    expect($progressBefore['completed_count'])->toBe(0);
    expect($progressBefore['required_count'])->toBe(3);
    expect($progressBefore['progress_percent'])->toBe(0.0);
    expect($progressBefore['is_completed'])->toBeFalse();

    // Mark 1 resource completed
    $service->markCompleted($this->student, $resource1);

    $progressAfter1 = $service->calculateCourseProgress($this->course, $this->student);
    expect($progressAfter1['completed_count'])->toBe(1);
    expect($progressAfter1['progress_percent'])->toBe(33.3);

    // Mark remaining items completed
    $service->markCompleted($this->student, $resource2);
    $service->markCompleted($this->student, $assignment);

    $progressFinal = $service->calculateCourseProgress($this->course, $this->student);
    expect($progressFinal['completed_count'])->toBe(3);
    expect($progressFinal['progress_percent'])->toBe(100.0);
    expect($progressFinal['is_completed'])->toBeTrue();
});

test('student global progress endpoint calculates progress across multiple courses', function () {
    $course2 = Course::create([
        'name' => 'Chemistry 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $course2->students()->attach($this->student->id);

    $response = $this->actingAs($this->student)->getJson('/api/v1/student/progress');
    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_enrolled_courses', 2);
});

test('non enrolled student cannot access course progress endpoint', function () {
    $student2 = User::factory()->create();
    $student2->assignRole('student');

    $response = $this->actingAs($student2)->getJson("/api/v1/courses/{$this->course->id}/progress");
    $response->assertStatus(403);
});
