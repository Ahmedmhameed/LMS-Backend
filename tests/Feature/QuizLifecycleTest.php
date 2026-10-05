<?php

use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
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
        'name' => 'Chemistry 101',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->topic = Topic::create([
        'course_id' => $this->course->id,
        'title' => 'Periodic Table',
    ]);

    $this->course->students()->attach($this->student->id);

    $this->question = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'Symbol for Gold?',
        'type' => 'mcq',
        'options' => ['A' => 'Au', 'B' => 'Ag'],
        'correct_option' => 'A',
        'points' => 10,
        'status' => 'approved',
    ]);
});

test('student cannot start attempt on draft or archived quiz', function () {
    $draftQuiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Draft Chemistry Quiz',
        'status' => 'draft',
    ]);
    $draftQuiz->questions()->attach($this->question->id, ['order' => 0]);

    $res = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/quizzes/{$draftQuiz->id}/start");

    expect(in_array($res->status(), [403, 422]))->toBeTrue();
});

test('active in-progress attempt started during publication can save answers and submit even if quiz is unpublished mid-attempt', function () {
    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Live Quiz',
        'duration_minutes' => 30,
        'max_attempts' => 1,
        'status' => 'published',
    ]);
    $quiz->questions()->attach($this->question->id, ['order' => 0]);

    // Student starts attempt while published
    $startRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/quizzes/{$quiz->id}/start");
    $startRes->assertStatus(201);
    $attemptId = $startRes->json('data.id');

    // Teacher unpublishes quiz mid-attempt
    $quiz->update(['status' => 'draft']);

    // Student saves answer to active attempt
    $saveRes = $this->actingAs($this->student, 'sanctum')
        ->putJson("/api/v1/quiz-attempts/{$attemptId}/answers/{$this->question->id}", [
            'selected_option' => 'A',
        ]);
    $saveRes->assertStatus(200);

    // Student submits active attempt
    $submitRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/quiz-attempts/{$attemptId}/submit");
    $submitRes->assertStatus(200);

    $attempt = QuizAttempt::find($attemptId);
    expect((float) $attempt->total_score)->toBe(10.0);
});

test('it rejects attaching a question from a different course to a quiz', function () {
    // Create Course B and its own topic
    $courseB = Course::create([
        'name' => 'Physics 101',
        'teacher_id' => $this->teacher->id,
    ]);

    $topicB = Topic::create([
        'course_id' => $courseB->id,
        'title' => 'Kinematics',
    ]);

    // Create a question in Course B
    $questionB = Question::create([
        'topic_id' => $topicB->id,
        'prompt' => 'Speed of light?',
        'type' => 'mcq',
        'options' => ['A' => '3e8', 'B' => '3e9'],
        'correct_option' => 'A',
        'points' => 10,
        'status' => 'approved',
    ]);

    // Create a quiz in Course A
    $quizA = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Chemistry Quiz',
        'status' => 'draft',
    ]);

    // Attempt to attach Question B to Quiz A
    $res = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/quizzes/{$quizA->id}/questions", [
            'question_id' => $questionB->id,
        ]);

    // Should return 404 (ModelNotFoundException) or 422 because the question scoped query fails
    expect(in_array($res->status(), [404, 422]))->toBeTrue();
});
