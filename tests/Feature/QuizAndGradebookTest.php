<?php

use App\Models\Course;
use App\Models\GradeCategory;
use App\Models\GradeItem;
use App\Models\Question;
use App\Models\Quiz;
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

    $this->otherStudent = User::factory()->create();
    $this->otherStudent->assignRole('student');

    $this->course = Course::create([
        'name' => 'Math 101',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->topic = Topic::create([
        'course_id' => $this->course->id,
        'title' => 'General Algebra',
    ]);

    $this->course->students()->attach($this->student->id);
});

test('teacher can create, attach questions, and publish quiz', function () {
    $res = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/quizzes", [
            'title' => 'Midterm Exam',
            'description' => 'Test 1',
            'duration_minutes' => 45,
            'max_attempts' => 1,
            'passing_grade_percent' => 70,
        ]);

    $res->assertStatus(201)
        ->assertJsonPath('data.title', 'Midterm Exam');

    $quizId = $res->json('data.id');

    $question = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'What is 5 + 5?',
        'type' => 'mcq',
        'options' => ['A' => '10', 'B' => '12'],
        'correct_option' => 'A',
        'points' => 10,
        'status' => 'approved',
    ]);

    $attachRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/quizzes/{$quizId}/questions", [
            'question_id' => $question->id,
        ]);

    $attachRes->assertStatus(200);

    $pubRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/quizzes/{$quizId}/publish");

    $pubRes->assertStatus(200)
        ->assertJsonPath('data.status', 'published');
});

test('student can start timed quiz attempt and submit answers', function () {
    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Pop Quiz',
        'duration_minutes' => 30,
        'max_attempts' => 1,
        'passing_grade_percent' => 50,
        'status' => 'published',
    ]);

    $question = Question::create([
        'topic_id' => $this->topic->id,
        'prompt' => 'Capital of France?',
        'type' => 'mcq',
        'options' => ['A' => 'Paris', 'B' => 'Rome'],
        'correct_option' => 'A',
        'points' => 10,
        'status' => 'approved',
    ]);

    $quiz->questions()->attach($question->id, ['order' => 0]);

    // Student starts attempt
    $startRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/quizzes/{$quiz->id}/start");

    $startRes->assertStatus(201)
        ->assertJsonPath('data.status', 'in_progress');

    $attemptId = $startRes->json('data.id');

    // Save answer
    $saveRes = $this->actingAs($this->student, 'sanctum')
        ->putJson("/api/v1/quiz-attempts/{$attemptId}/answers/{$question->id}", [
            'selected_option' => 'A',
        ]);

    $saveRes->assertStatus(200);

    // Submit attempt
    $submitRes = $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/quiz-attempts/{$attemptId}/submit");

    $submitRes->assertStatus(200);
    expect((float) $submitRes->json('data.total_score'))->toBe(10.0);
});

test('centralized gradebook matrices and teacher grade overrides work', function () {
    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Quiz 1',
        'status' => 'published',
    ]);

    $item = GradeItem::create([
        'course_id' => $this->course->id,
        'title' => 'Quiz 1',
        'item_type' => 'quiz',
        'item_id' => $quiz->id,
        'max_points' => 100,
    ]);

    $quiz->attempts()->create([
        'student_id' => $this->student->id,
        'status' => 'released',
        'started_at' => now()->subMinutes(5),
        'expires_at' => now(),
        'total_score' => 85,
    ]);

    StudentGrade::create([
        'grade_item_id' => $item->id,
        'student_id' => $this->student->id,
        'calculated_score' => 85.0,
        'is_released' => true,
    ]);

    // Student view
    $studentGradeRes = $this->actingAs($this->student, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/gradebook/me");

    $studentGradeRes->assertStatus(200)
        ->assertJsonPath('data.overall_percent', 85)
        ->assertJsonPath('data.letter_grade', 'B');

    // Teacher override
    $overrideRes = $this->actingAs($this->teacher, 'sanctum')
        ->postJson("/api/v1/grade-items/{$item->id}/override", [
            'student_id' => $this->student->id,
            'override_score' => 95.0,
            'override_reason' => 'Bonus points',
        ]);

    $overrideRes->assertStatus(200);

    // Re-check student grade after override
    $updatedStudentGradeRes = $this->actingAs($this->student, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/gradebook/me");

    $updatedStudentGradeRes->assertStatus(200)
        ->assertJsonPath('data.overall_percent', 95)
        ->assertJsonPath('data.letter_grade', 'A');
});
