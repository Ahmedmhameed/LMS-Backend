<?php

use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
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
        'name' => 'Biology 101',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->topic = Topic::create([
        'course_id' => $this->course->id,
        'title' => 'Genetics',
    ]);

    $this->course->students()->attach($this->student->id);
});

test('question with quiz attempt answer cannot be deleted and returns 409 conflict', function () {
    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Genetics Quiz',
        'status' => 'published',
    ]);

    $question = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'What is DNA?',
        'type' => 'essay',
        'points' => 10,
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
        'total_score' => 10,
    ]);

    QuizAttemptAnswer::create([
        'quiz_attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Deoxyribonucleic acid',
        'final_score' => 10.0,
        'graded_by' => 'system',
    ]);

    // Deleting question must fail with 409 Conflict
    $res = $this->actingAs($this->teacher, 'sanctum')
        ->deleteJson("/api/v1/questions/{$question->id}");

    $res->assertStatus(409);
});

test('topic with quiz attempt answer cannot be deleted and returns 409 conflict', function () {
    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Genetics Quiz 2',
        'status' => 'published',
    ]);

    $question = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'What is RNA?',
        'type' => 'essay',
        'points' => 10,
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
        'total_score' => 10,
    ]);

    QuizAttemptAnswer::create([
        'quiz_attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Ribonucleic acid',
        'final_score' => 10.0,
        'graded_by' => 'system',
    ]);

    // Deleting topic must fail with 409 Conflict
    $res = $this->actingAs($this->teacher, 'sanctum')
        ->deleteJson("/api/v1/topics/{$this->topic->id}");

    $res->assertStatus(409);
});

test('unused question and topic can be deleted cleanly', function () {
    $unusedTopic = Topic::create(['course_id' => $this->course->id, 'title' => 'Unused Topic']);
    $unusedQuestion = Question::create(['topic_id' => $unusedTopic->id, 'prompt' => 'Unused?', 'type' => 'mcq', 'points' => 5, 'status' => 'approved']);

    $qRes = $this->actingAs($this->teacher, 'sanctum')
        ->deleteJson("/api/v1/questions/{$unusedQuestion->id}");
    $qRes->assertStatus(204);

    $tRes = $this->actingAs($this->teacher, 'sanctum')
        ->deleteJson("/api/v1/topics/{$unusedTopic->id}");
    $tRes->assertStatus(204);
});
