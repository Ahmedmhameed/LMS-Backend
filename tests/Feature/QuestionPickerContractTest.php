<?php

use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('teacher');

    $this->course = Course::create([
        'name' => 'Physics 301',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->topic = Topic::create([
        'course_id' => $this->course->id,
        'title' => 'Quantum Mechanics',
    ]);

    $this->q1 = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'What is Planck constant?',
        'type' => 'mcq',
        'points' => 10,
        'status' => 'approved',
    ]);

    $this->q2 = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'Schrodinger equation?',
        'type' => 'mcq',
        'points' => 10,
        'status' => 'approved',
    ]);

    $this->quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Quantum Quiz',
        'status' => 'published',
    ]);

    $this->quiz->questions()->attach($this->q1->id, ['order' => 0]);
});

test('course questions endpoint accepts quiz_id and returns correct is_attached flag', function () {
    $res = $this->actingAs($this->teacher, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/questions?quiz_id={$this->quiz->id}");

    $res->assertStatus(200);

    $data = $res->json('data');
    expect(count($data))->toBe(2);

    $q1Data = collect($data)->firstWhere('id', $this->q1->id);
    $q2Data = collect($data)->firstWhere('id', $this->q2->id);

    expect($q1Data['is_attached'])->toBeTrue();
    expect($q2Data['is_attached'])->toBeFalse();
});

test('course questions endpoint prevents IDOR when quiz_id belongs to another course', function () {
    $otherCourse = Course::create([
        'name' => 'Other Course',
        'teacher_id' => $this->teacher->id,
    ]);
    $otherQuiz = Quiz::create([
        'course_id' => $otherCourse->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Unrelated Quiz',
    ]);

    $res = $this->actingAs($this->teacher, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/questions?quiz_id={$otherQuiz->id}");

    $res->assertStatus(200);

    // Should return course questions without leaking other course quiz attached state
    $data = $res->json('data');
    expect(count($data))->toBe(2);
    expect(collect($data)->pluck('is_attached')->all())->each->toBeFalse();
});
