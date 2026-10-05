<?php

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

    $this->studentB = User::factory()->create();
    $this->studentB->assignRole('student');

    $this->courseA = Course::create([
        'name' => 'Course A',
        'teacher_id' => $this->teacherA->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->courseA->students()->attach($this->studentA->id);

    $this->courseB = Course::create([
        'name' => 'Course B',
        'teacher_id' => $this->teacherB->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->courseB->students()->attach($this->studentB->id);
});

test('teacher cannot access analytics of unowned course', function () {
    $this->actingAs($this->teacherB)
        ->getJson("/api/v1/courses/{$this->courseA->id}/analytics")
        ->assertStatus(403);
});

test('student cannot access student dashboard as a teacher', function () {
    $this->actingAs($this->teacherA)
        ->getJson('/api/v1/student/dashboard')
        ->assertStatus(403);
});

test('student B cannot access progress of course A where not enrolled', function () {
    $this->actingAs($this->studentB)
        ->getJson("/api/v1/courses/{$this->courseA->id}/progress")
        ->assertStatus(403);
});
