<?php

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Http\Resources\AnswerResource;
use App\Http\Resources\SubmissionResource;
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
        'name' => 'Chemistry 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach([$this->student->id]);

    $this->topic = \App\Models\Topic::create([
        'course_id' => $this->course->id,
        'title' => 'General Organic',
    ]);

    $this->mcqQuestion = Question::create([
        'topic_id' => $this->topic->id,
        'created_by' => $this->teacher->id,
        'type' => 'mcq',
        'prompt' => 'What is H2O?',
        'options' => ['A' => 'Water', 'B' => 'Gold'],
        'correct_option' => 'A',
        'points' => 5,
    ]);

    $this->assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Chemistry Quiz',
        'status' => 'published',
    ]);
    $this->assignment->questions()->attach($this->mcqQuestion->id);

    $this->submission = Submission::create([
        'assignment_id' => $this->assignment->id,
        'student_id' => $this->student->id,
        'status' => 'in_progress',
    ]);
});

test('AnswerResource includes top level question_id final_score ai_score ai_feedback teacher_score and teacher_feedback', function () {
    $answer = $this->submission->answers()->create([
        'question_id' => $this->mcqQuestion->id,
        'answer_text' => null,
        'selected_option' => 'A',
        'ai_score' => null,
        'ai_feedback' => 'Correct choice.',
        'teacher_score' => 5,
        'teacher_feedback' => 'Well done.',
        'final_score' => 5,
        'graded_by' => 'system',
    ]);

    $resource = (new AnswerResource($answer->load('question')))->resolve((clone request())->setUserResolver(fn () => $this->teacher));

    expect($resource)->toHaveKeys([
        'id', 'submission_id', 'question_id', 'score', 'final_score',
        'ai_score', 'ai_feedback', 'teacher_score', 'teacher_feedback',
        'feedback', 'graded_by', 'question', 'answer_text', 'selected_option'
    ])
    ->and($resource['question_id'])->toBe($this->mcqQuestion->id)
    ->and($resource['final_score'])->toEqual(5)
    ->and($resource['ai_feedback'])->toBe('Correct choice.')
    ->and($resource['teacher_score'])->toEqual(5)
    ->and($resource['teacher_feedback'])->toBe('Well done.');
});

test('SubmissionResource answers_pending_ai counts 0 when objective questions are graded without ai_score', function () {
    $this->submission->answers()->create([
        'question_id' => $this->mcqQuestion->id,
        'selected_option' => 'A',
        'ai_score' => null,
        'final_score' => 5,
        'graded_by' => 'system',
    ]);

    $this->submission->load(['answers.question']);
    $resource = (new SubmissionResource($this->submission))->resolve((clone request())->setUserResolver(fn () => $this->teacher));

    expect($resource['answers_pending_ai'])->toBe(0)
        ->and($resource['total_score'])->toEqual(5);
});

test('GradeReviewController show endpoint returns full review fields for answers', function () {
    $this->submission->answers()->create([
        'question_id' => $this->mcqQuestion->id,
        'selected_option' => 'A',
        'ai_score' => 4,
        'ai_feedback' => 'Good attempt',
        'teacher_score' => 5,
        'teacher_feedback' => 'Perfect',
        'final_score' => 5,
        'graded_by' => 'teacher',
    ]);

    $response = $this->actingAs($this->teacher)->getJson("/api/v1/submissions/{$this->submission->id}/review");
    $response->assertStatus(200);

    $answerData = $response->json('data.answers.0');
    expect($answerData)->toHaveKeys(['question_id', 'final_score', 'ai_score', 'ai_feedback', 'teacher_score', 'teacher_feedback']);
});

test('submitting finalizing recalculates objective scores and total score', function () {
    $this->submission->answers()->create([
        'question_id' => $this->mcqQuestion->id,
        'selected_option' => 'A',
    ]);

    $response = $this->actingAs($this->student)->postJson("/api/v1/submissions/{$this->submission->id}/submit");
    $response->assertStatus(200)->assertJsonMissingPath('data.total_score');

    $this->submission->refresh();
    expect($this->submission->status->value)->toBe('submitted')
        ->and($this->submission->answers()->first()->final_score)->toEqual(5);
});
