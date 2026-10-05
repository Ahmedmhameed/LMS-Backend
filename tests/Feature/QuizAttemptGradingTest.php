<?php

use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\StudentGrade;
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
        'name' => 'Literature 101',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->topic = Topic::create([
        'course_id' => $this->course->id,
        'title' => 'Essays',
    ]);

    $this->course->students()->attach($this->student->id);
});

test('teacher can override grade on open-ended quiz attempt answer', function () {
    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Essay Quiz',
        'duration_minutes' => 30,
        'max_attempts' => 1,
        'status' => 'published',
    ]);

    $question = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'Explain symbolism in Hamlet.',
        'type' => 'essay',
        'points' => 20,
        'status' => 'approved',
    ]);

    $quiz->questions()->attach($question->id, ['order' => 0]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $this->student->id,
        'attempt_number' => 1,
        'status' => 'submitted',
        'started_at' => now()->subMinutes(10),
        'expires_at' => now()->addMinutes(30),
        'submitted_at' => now(),
        'question_order' => [$question->id],
        'total_score' => 0,
        'answers_pending_ai' => 1,
    ]);

    $answer = QuizAttemptAnswer::create([
        'quiz_attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'The ghost symbolizes unresolved conflict and death.',
        'graded_by' => 'ai',
        'final_score' => 0.0,
    ]);

    $response = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/quiz-attempt-answers/{$answer->id}/override", [
            'teacher_score' => 18.5,
            'teacher_feedback' => 'Great insight into the ghost symbolism.',
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.final_score', 18.5)
        ->assertJsonPath('data.graded_by', 'teacher')
        ->assertJsonPath('data.teacher_feedback', 'Great insight into the ghost symbolism.');

    $attempt->refresh();
    expect((float) $attempt->total_score)->toBe(18.5)
        ->and($attempt->answers_pending_ai)->toBe(0)
        ->and(in_array($attempt->status, ['graded', 'released']))->toBeTrue();

    // Verify Gradebook item synced automatically
    $studentGrade = StudentGrade::where('student_id', $this->student->id)->first();
    expect($studentGrade)->not->toBeNull()
        ->and((float) $studentGrade->calculated_score)->toBe(18.5);
});

test('submitting quiz attempt creates idempotent 0-score answers for unanswered questions', function () {
    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Mixed Quiz',
        'duration_minutes' => 30,
        'max_attempts' => 1,
        'status' => 'published',
        'ai_grading_mode' => 'manual_review',
    ]);

    $q1 = Question::create(['topic_id' => $this->topic->id, 'prompt' => 'Q1', 'type' => 'mcq', 'options' => ['A' => '1', 'B' => '2'], 'correct_option' => 'A', 'points' => 10, 'status' => 'approved']);
    $q2 = Question::create(['topic_id' => $this->topic->id, 'prompt' => 'Q2', 'type' => 'mcq', 'options' => ['A' => '1', 'B' => '2'], 'correct_option' => 'A', 'points' => 10, 'status' => 'approved']);
    $q3 = Question::create(['topic_id' => $this->topic->id, 'prompt' => 'Q3 Essay Unanswered', 'type' => 'essay', 'points' => 10, 'status' => 'approved']);
    $q4 = Question::create(['topic_id' => $this->topic->id, 'prompt' => 'Q4 Essay Answered', 'type' => 'essay', 'points' => 10, 'status' => 'approved']);

    $quiz->questions()->attach($q1->id, ['order' => 0]);
    $quiz->questions()->attach($q2->id, ['order' => 1]);
    $quiz->questions()->attach($q3->id, ['order' => 2]);
    $quiz->questions()->attach($q4->id, ['order' => 3]);

    $startRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/quizzes/{$quiz->id}/start");
    $attemptId = $startRes->json('data.id');

    // Student only saves Q1 and Q4
    $this->actingAs($this->student, 'sanctum')
        ->putJson("/api/v1/quiz-attempts/{$attemptId}/answers/{$q1->id}", ['selected_option' => 'A']);
    $this->actingAs($this->student, 'sanctum')
        ->putJson("/api/v1/quiz-attempts/{$attemptId}/answers/{$q4->id}", ['answer_text' => 'My detailed essay answer.']);

    // Submit attempt
    $submitRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/quiz-attempts/{$attemptId}/submit");

    $submitRes->assertStatus(200);

    // Verify all 4 questions have answers
    $answers = QuizAttemptAnswer::where('quiz_attempt_id', $attemptId)->get();
    expect($answers->count())->toBe(4);

    $a3 = $answers->where('question_id', $q3->id)->first();
    expect($a3)->not->toBeNull()
        ->and((float) $a3->final_score)->toBe(0.0)
        ->and($a3->graded_by instanceof \BackedEnum ? $a3->graded_by->value : (string) $a3->graded_by)->toBe('system');

    // Verify pending AI count is 1 (only Q4, not Q3)
    $attempt = QuizAttempt::find($attemptId);
    expect($attempt->answers_pending_ai)->toBe(1);
});
