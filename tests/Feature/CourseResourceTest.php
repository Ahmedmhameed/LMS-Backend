<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('includes the enrollment status when the student course has a loaded pivot', function () {
    Role::create(['name' => 'student']);
    $student = User::factory()->create()->assignRole('student');
    $course = Course::factory()->create();
    $course->students()->attach($student, ['status' => 'pending']);

    $this->actingAs($student, 'sanctum')
        ->getJson('/api/v1/student/courses')
        ->assertOk()
        ->assertJsonPath('data.0.id', $course->id)
        ->assertJsonPath('data.0.user_enrollment_status', 'pending');
});

it('omits the enrollment status when the course has no loaded pivot', function () {
    Role::create(['name' => 'teacher']);
    $teacher = User::factory()->create()->assignRole('teacher');
    $course = Course::factory()->for($teacher, 'teacher')->create();

    $this->actingAs($teacher, 'sanctum')
        ->getJson("/api/v1/courses/{$course->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $course->id)
        ->assertJsonMissingPath('data.user_enrollment_status');
});
