<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Resource;
use App\Models\User;
use App\Services\Content\HtmlSanitizerService;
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

    $this->moduleA = Module::create([
        'course_id' => $this->courseA->id,
        'title' => 'Module A',
        'status' => 'published',
    ]);

    $this->lessonA = Lesson::create([
        'module_id' => $this->moduleA->id,
        'title' => 'Lesson A',
        'type' => 'text',
        'status' => 'published',
    ]);
});

test('non enrolled student B cannot access course A lessons or resources', function () {
    // Cannot view lesson
    $this->actingAs($this->studentB)->getJson("/api/v1/lessons/{$this->lessonA->id}")
        ->assertStatus(403);

    // Cannot list module lessons
    $this->actingAs($this->studentB)->getJson("/api/v1/modules/{$this->moduleA->id}/lessons")
        ->assertStatus(403);
});

test('teacher B cannot modify or delete teacher A course content', function () {
    // Teacher B tries to edit Teacher A's lesson
    $this->actingAs($this->teacherB)->putJson("/api/v1/lessons/{$this->lessonA->id}", [
        'title' => 'Hacked Title',
    ])->assertStatus(403);

    // Teacher B tries to delete Teacher A's lesson
    $this->actingAs($this->teacherB)->deleteJson("/api/v1/lessons/{$this->lessonA->id}")
        ->assertStatus(403);
});

test('html sanitizer removes dangerous XSS tags and event handlers while preserving safe media', function () {
    $sanitizer = new HtmlSanitizerService();

    $maliciousHtml = '<p>Hello</p><script>alert("xss")</script><img src="x" onerror="alert(1)"/><a href="javascript:alert(2)">Click</a>';
    $clean = $sanitizer->sanitize($maliciousHtml);

    expect($clean)->not->toContain('<script>');
    expect($clean)->not->toContain('onerror');
    expect($clean)->not->toContain('javascript:');
    expect($clean)->toContain('<p>Hello</p>');

    // Embed allowlisting check
    expect($sanitizer->isAllowedIframeSrc('https://www.youtube.com/embed/dQw4w9WgXcQ'))->toBeTrue();
    expect($sanitizer->isAllowedIframeSrc('https://player.vimeo.com/video/12345'))->toBeTrue();
    expect($sanitizer->isAllowedIframeSrc('https://malicious-site.com/embed'))->toBeFalse();
});
