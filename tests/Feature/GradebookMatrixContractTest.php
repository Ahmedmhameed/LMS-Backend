<?php

use App\Models\Assignment;
use App\Models\Course;
use App\Models\GradeCategory;
use App\Models\GradeItem;
use App\Models\StudentGrade;
use App\Models\Submission;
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
        'name' => 'Physics 101',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->course->students()->attach($this->student->id);

    $this->category = GradeCategory::create([
        'course_id' => $this->course->id,
        'name' => 'Exams',
        'weight' => 50.0,
    ]);

    $assignment = Assignment::factory()->forCourse($this->course)->forTeacher($this->teacher)->published()->create();
    Submission::factory()->create([
        'assignment_id' => $assignment->id,
        'student_id' => $this->student->id,
        'status' => 'released',
        'total_score' => 92,
    ]);

    $this->gradeItem = GradeItem::create([
        'course_id' => $this->course->id,
        'category_id' => $this->category->id,
        'title' => 'Exam 1',
        'item_type' => 'assignment',
        'item_id' => $assignment->id,
        'max_points' => 100,
    ]);

    StudentGrade::create([
        'grade_item_id' => $this->gradeItem->id,
        'student_id' => $this->student->id,
        'calculated_score' => 92.0,
        'is_released' => true,
    ]);
});

test('teacher gradebook endpoint returns exact canonical TeacherGradebookMatrixData contract', function () {
    $response = $this->actingAs($this->teacher, 'sanctum')
        ->getJson("/api/v1/courses/{$this->course->id}/gradebook");

    $response->assertStatus(200);

    $data = $response->json('data');

    // Assert top-level keys exist
    expect($data)->toHaveKeys(['students', 'categories', 'grade_items', 'matrix', 'totals']);

    // Assert students array structure
    expect($data['students'])->toBeArray()->and(count($data['students']))->toBe(1);
    expect($data['students'][0])->toHaveKeys(['id', 'name', 'email']);

    // Assert matrix is dictionary keyed by student_id -> grade_item_id
    $studentId = $this->student->id;
    $itemId = $this->gradeItem->id;

    expect($data['matrix'])->toBeArray();
    expect($data['matrix'])->toHaveKey((string) $studentId);
    expect($data['matrix'][(string) $studentId])->toHaveKey((string) $itemId);
    expect((float) $data['matrix'][(string) $studentId][(string) $itemId]['effective_score'])->toBe(92.0);

    // Assert totals is dictionary keyed by student_id
    expect($data['totals'])->toBeArray();
    expect($data['totals'])->toHaveKey((string) $studentId);
    expect((float) $data['totals'][(string) $studentId]['overall_percent'])->toBe(92.0);
    expect($data['totals'][(string) $studentId]['letter_grade'])->toBe('A');
});

test('calculateStudentCourseGrade computes both graded overall percent and total course completion percent', function () {
    // Add second item (unreleased/ungraded)
    $item2 = GradeItem::create([
        'course_id' => $this->course->id,
        'category_id' => $this->category->id,
        'title' => 'Exam 2 (Upcoming)',
        'item_type' => 'assignment',
        'item_id' => 2,
        'max_points' => 90,
    ]);

    $service = app(\App\Services\Gradebook\GradebookService::class);
    $result = $service->calculateStudentCourseGrade($this->course, $this->student);

    expect($result)->toHaveKey('overall_percent')
        ->and($result)->toHaveKey('course_completion_percent')
        ->and((float) $result['overall_percent'])->toBe(92.0) // 92 / 100 on released exam 1
        ->and((float) $result['course_completion_percent'])->toBe(48.42); // 92 / 190 total course points = 48.42%
});
