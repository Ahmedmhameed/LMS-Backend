<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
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
        'name' => 'Database Systems',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach($this->student->id);

    $this->module = Module::create([
        'course_id' => $this->course->id,
        'title' => 'Module 1: Relational Algebra',
        'status' => 'published',
    ]);

    $this->lesson1 = Lesson::create([
        'module_id' => $this->module->id,
        'title' => 'Lesson 1: Select & Project',
        'status' => 'published',
        'is_required' => true,
    ]);

    $this->lesson2 = Lesson::create([
        'module_id' => $this->module->id,
        'title' => 'Lesson 2: Joins & Aggregates',
        'status' => 'published',
        'is_required' => true,
    ]);
});

test('student marking lesson complete updates activity completion and progress percentages', function () {
    $service = app(ActivityCompletionService::class);

    // Initial course progress is 0%
    $initial = $service->calculateCourseProgress($this->course, $this->student);
    expect($initial['progress_percent'])->toBe(0.0);
    expect($initial['required_count'])->toBe(2);

    // Student completes Lesson 1 via API
    $res = $this->actingAs($this->student)->postJson("/api/v1/lessons/{$this->lesson1->id}/complete");
    $res->assertStatus(200)
        ->assertJsonPath('data.status', 'completed');

    // Updated progress is 50%
    $updated = $service->calculateCourseProgress($this->course, $this->student);
    expect($updated['progress_percent'])->toBe(50.0);
    expect($updated['completed_count'])->toBe(1);

    // Duplicate completion is idempotent
    $res2 = $this->actingAs($this->student)->postJson("/api/v1/lessons/{$this->lesson1->id}/complete");
    $res2->assertStatus(200);

    $updated2 = $service->calculateCourseProgress($this->course, $this->student);
    expect($updated2['progress_percent'])->toBe(50.0);

    // Student completes Lesson 2
    $this->actingAs($this->student)->postJson("/api/v1/lessons/{$this->lesson2->id}/complete")
        ->assertStatus(200);

    $finalProgress = $service->calculateCourseProgress($this->course, $this->student);
    expect($finalProgress['progress_percent'])->toBe(100.0);
    expect($finalProgress['is_completed'])->toBeTrue();
});
