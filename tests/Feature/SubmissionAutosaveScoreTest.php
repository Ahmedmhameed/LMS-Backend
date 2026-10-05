<?php

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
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
        'name' => 'Math 202',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->topic = Topic::create([
        'course_id' => $this->course->id,
        'title' => 'Calculus',
    ]);

    $this->course->students()->attach($this->student->id);

    $this->q1 = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'Derivative of x^2?',
        'type' => 'mcq',
        'options' => ['A' => '2x', 'B' => 'x'],
        'correct_option' => 'A',
        'points' => 10,
        'status' => 'approved',
    ]);

    $this->q2 = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'Integral of 1/x?',
        'type' => 'mcq',
        'options' => ['A' => 'ln(x)', 'B' => 'e^x'],
        'correct_option' => 'A',
        'points' => 15,
        'status' => 'approved',
    ]);

    $this->assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Calculus Homework',
        'status' => 'published',
    ]);

    $this->assignment->questions()->attach($this->q1->id, ['order' => 0]);
    $this->assignment->questions()->attach($this->q2->id, ['order' => 1]);

    $this->submission = Submission::create([
        'assignment_id' => $this->assignment->id,
        'student_id' => $this->student->id,
        'status' => 'in_progress',
        'total_score' => 0.0,
    ]);
});

test('autosaving objective answers atomically recalculates submission total_score', function () {
    $res = $this->actingAs($this->student, 'sanctum')
        ->putJson("/api/v1/submissions/{$this->submission->id}/answers", [
            'answers' => [
                ['question_id' => $this->q1->id, 'selected_option' => 'A'],
                ['question_id' => $this->q2->id, 'selected_option' => 'A'],
            ],
        ]);

    $res->assertStatus(200);

    $this->submission->refresh();
    expect((float) $this->submission->total_score)->toBe(25.0);
});
