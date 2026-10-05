<?php

use App\Models\Course;
use App\Models\CourseEnrollmentCode;
use App\Models\Module;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

test('teacher can create, list, and update modules for course', function () {
    $response = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/modules", [
            'title' => 'Module 1: Kinematics',
            'description' => 'Introduction to motion',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.title', 'Module 1: Kinematics');

    $moduleId = $response->json('data.id');

    $listRes = $this->actingAs($this->student, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/modules");

    $listRes->assertStatus(200)
        ->assertJsonCount(1, 'data');

    $updateRes = $this->actingAs($this->teacher, 'sanctum')
        ->putJson("/api/v1/modules/{$moduleId}", [
            'title' => 'Module 1: Advanced Kinematics',
        ]);

    $updateRes->assertStatus(200)
        ->assertJsonPath('data.title', 'Module 1: Advanced Kinematics');
});

test('teacher can add page and url resources to module', function () {
    $module = Module::create([
        'course_id' => $this->course->id,
        'title' => 'Module 1',
    ]);

    $pageRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/modules/{$module->id}/resources", [
            'title' => 'Read Syllabus',
            'type' => 'page',
            'content_html' => '<p>Welcome to Physics</p>',
        ]);

    $pageRes->assertStatus(201)
        ->assertJsonPath('data.type', 'page');

    $urlRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/modules/{$module->id}/resources", [
            'title' => 'Physics Lab Link',
            'type' => 'url',
            'external_url' => 'https://example.com/lab',
        ]);

    $urlRes->assertStatus(201)
        ->assertJsonPath('data.type', 'url');
});

test('teacher can upload protected file resource and student can download', function () {
    Storage::fake('local');

    $module = Module::create([
        'course_id' => $this->course->id,
        'title' => 'Module 1',
    ]);

    $file = UploadedFile::fake()->create('lecture.pdf', 500, 'application/pdf');

    $res = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/modules/{$module->id}/resources", [
            'title' => 'Lecture Slides',
            'type' => 'file',
            'file' => $file,
        ]);

    $res->assertStatus(201);
    $resourceId = $res->json('data.id');

    // Student enrolled can download
    $downloadRes = $this->actingAs($this->student, 'sanctum')
        ->get("/api/v1/resources/{$resourceId}/download");

    $downloadRes->assertStatus(200);

    // Unenrolled student gets 403 (IDOR prevention)
    $unauthRes = $this->actingAs($this->otherStudent, 'sanctum')
        ->get("/api/v1/resources/{$resourceId}/download");

    $unauthRes->assertStatus(403);
});

test('teacher generates self-enrollment code and student enrolls', function () {
    $codeRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/enrollment-code", [
            'code' => 'PHYS2026',
        ]);

    $codeRes->assertStatus(201)
        ->assertJsonPath('data.code', 'PHYS2026');

    // Other student self enrolls with valid code
    $enrollRes = $this->actingAs($this->otherStudent, 'sanctum')
        ->postJson('/api/v1/enroll/self', [
            'code' => 'PHYS2026',
        ]);

    $enrollRes->assertStatus(201)
        ->assertJsonPath('data.id', $this->course->id);

    expect($this->course->students()->where('users.id', $this->otherStudent->id)->exists())->toBeTrue();
});
