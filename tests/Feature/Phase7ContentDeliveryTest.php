<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Resource;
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

    $this->course = Course::create([
        'name' => 'Web Development 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach($this->student->id);

    $this->module = Module::create([
        'course_id' => $this->course->id,
        'title' => 'Module 1: Foundations',
        'order' => 0,
        'status' => 'published',
    ]);
});

test('teacher can create module, lesson, and attach resources', function () {
    // 1. Create Lesson
    $lessonResponse = $this->actingAs($this->teacher)->postJson("/api/v1/modules/{$this->module->id}/lessons", [
        'title' => 'Lesson 1: Introduction to HTTP',
        'description' => 'Understanding request & response lifecycle',
        'content' => '<p>HTTP is a stateless protocol.</p>',
        'type' => 'text',
        'estimated_duration_minutes' => 10,
        'status' => 'published',
    ]);

    $lessonResponse->assertStatus(201)
        ->assertJsonPath('data.title', 'Lesson 1: Introduction to HTTP');

    $lessonId = $lessonResponse->json('data.id');

    // 2. Attach Resource to Lesson
    $resourceResponse = $this->actingAs($this->teacher)->postJson("/api/v1/lessons/{$lessonId}/resources", [
        'title' => 'HTTP Cheat Sheet Link',
        'type' => 'url',
        'external_url' => 'https://developer.mozilla.org/en-US/docs/Web/HTTP',
    ]);

    $resourceResponse->assertStatus(201)
        ->assertJsonPath('data.title', 'HTTP Cheat Sheet Link');
});

test('draft lessons are hidden from students but visible to teacher', function () {
    $publishedLesson = Lesson::create([
        'module_id' => $this->module->id,
        'title' => 'Published Lesson',
        'type' => 'text',
        'status' => 'published',
        'is_visible' => true,
        'order' => 0,
    ]);

    $draftLesson = Lesson::create([
        'module_id' => $this->module->id,
        'title' => 'Draft Lesson',
        'type' => 'text',
        'status' => 'draft',
        'is_visible' => true,
        'order' => 1,
    ]);

    // Teacher index gets both
    $teacherRes = $this->actingAs($this->teacher)->getJson("/api/v1/modules/{$this->module->id}/lessons");
    $teacherRes->assertStatus(200);
    expect(count($teacherRes->json('data')))->toBe(2);

    // Student index gets only published
    $studentRes = $this->actingAs($this->student)->getJson("/api/v1/modules/{$this->module->id}/lessons");
    $studentRes->assertStatus(200);
    expect(count($studentRes->json('data')))->toBe(1);
    expect($studentRes->json('data.0.id'))->toBe($publishedLesson->id);

    // Student single get draft returns 403
    $this->actingAs($this->student)->getJson("/api/v1/lessons/{$draftLesson->id}")
        ->assertStatus(403);
});

test('teacher can publish and unpublish lesson', function () {
    $lesson = Lesson::create([
        'module_id' => $this->module->id,
        'title' => 'Toggle Lesson',
        'type' => 'text',
        'status' => 'draft',
        'order' => 0,
    ]);

    // Publish
    $this->actingAs($this->teacher)->postJson("/api/v1/lessons/{$lesson->id}/publish")
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'published');

    // Unpublish
    $this->actingAs($this->teacher)->postJson("/api/v1/lessons/{$lesson->id}/unpublish")
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'draft');
});

test('lessons and modules can be reordered by teacher', function () {
    $lesson1 = Lesson::create(['module_id' => $this->module->id, 'title' => 'L1', 'order' => 0]);
    $lesson2 = Lesson::create(['module_id' => $this->module->id, 'title' => 'L2', 'order' => 1]);

    // Reorder lessons: put L2 first
    $this->actingAs($this->teacher)->postJson("/api/v1/modules/{$this->module->id}/lessons/reorder", [
        'lesson_ids' => [$lesson2->id, $lesson1->id],
    ])->assertStatus(200);

    expect($lesson1->fresh()->order)->toBe(1);
    expect($lesson2->fresh()->order)->toBe(0);
});

test('lesson sequence navigation provides previous and next lesson metadata', function () {
    $lesson1 = Lesson::create(['module_id' => $this->module->id, 'title' => 'L1', 'order' => 0, 'status' => 'published']);
    $lesson2 = Lesson::create(['module_id' => $this->module->id, 'title' => 'L2', 'order' => 1, 'status' => 'published']);
    $lesson3 = Lesson::create(['module_id' => $this->module->id, 'title' => 'L3', 'order' => 2, 'status' => 'published']);

    $res = $this->actingAs($this->student)->getJson("/api/v1/lessons/{$lesson2->id}/navigation");

    $res->assertStatus(200)
        ->assertJsonPath('data.previous_lesson.id', $lesson1->id)
        ->assertJsonPath('data.next_lesson.id', $lesson3->id);
});
