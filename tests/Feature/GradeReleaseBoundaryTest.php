<?php

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Rubric;
use App\Models\Submission;
use App\Models\User;
use App\Services\Gradebook\GradebookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('enforces assignment publication across every student grade response', function () {
    foreach (['teacher', 'student', 'admin'] as $role) {
        Role::findOrCreate($role);
    }

    $teacher = User::factory()->create()->assignRole('teacher');
    $admin = User::factory()->create()->assignRole('admin');
    $owner = User::factory()->create()->assignRole('student');
    $outsider = User::factory()->create()->assignRole('student');
    $course = Course::factory()->forTeacher($teacher)->create();
    $course->students()->attach($owner);
    $assignment = Assignment::factory()->forCourse($course)->forTeacher($teacher)->published()->create();
    $topic = $course->topics()->create(['title' => 'Topic']);
    $question = Question::factory()->forTopic($topic)->mcq()->approved()->create(['points' => 10]);
    $assignment->questions()->attach($question);
    $submission = Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $owner->id, 'status' => 'graded']);
    $answer = $submission->answers()->create(['question_id' => $question->id, 'final_score' => 8, 'teacher_feedback' => 'Review feedback']);
    $version = $submission->versions()->create(['version_number' => 1, 'submitted_at' => now(), 'status' => 'submitted']);
    $rubric = Rubric::create(['course_id' => $course->id, 'name' => 'Rubric']);
    $version->rubricGrade()->create(['submission_id' => $submission->id, 'rubric_id' => $rubric->id, 'total_score' => 8, 'graded_by' => $teacher->id, 'graded_at' => now()]);

    $gradebook = app(GradebookService::class);
    $grade = $gradebook->syncAssignmentGrade($submission);
    expect($grade->is_released)->toBeFalse();
    $grade->update(['is_released' => true]); // Simulate a stale flag from a previous version.

    $results = "/api/v1/submissions/{$submission->id}/results";
    $answers = "/api/v1/assignments/{$assignment->id}/submissions/{$submission->id}/answers";
    $versions = "/api/v1/submissions/{$submission->id}/versions";
    $studentGrades = "/api/v1/courses/{$course->id}/gradebook/me";

    $this->actingAs($owner, 'sanctum');
    foreach ([$results, $answers, "$answers/{$answer->id}", $versions] as $path) {
        $this->getJson($path)->assertForbidden();
    }
    $this->getJson($studentGrades)->assertOk()->assertJsonCount(0, 'data.items');
    $this->getJson('/api/v1/student/submissions')->assertOk()
        ->assertJsonMissingPath('data.0.total_score')
        ->assertJsonMissingPath('data.0.answers.0.final_score')
        ->assertJsonMissingPath('data.0.answers.0.feedback');
    $this->getJson('/api/v1/student/dashboard')->assertOk()->assertJsonCount(0, 'data.recent_grades');

    foreach ([$teacher, $admin] as $staff) {
        $this->actingAs($staff, 'sanctum');
        $this->getJson($results)->assertOk()->assertJsonPath('data.total_score', 8);
        $this->getJson($answers)->assertOk()->assertJsonPath('data.0.final_score', 8);
        $this->getJson("$answers/{$answer->id}")->assertOk()->assertJsonPath('data.final_score', 8);
        $this->getJson($versions)->assertOk()->assertJsonPath('data.0.rubric_grade.total_score', 8);
        $this->getJson("/api/v1/courses/{$course->id}/gradebook")->assertOk()
            ->assertJsonPath("data.matrix.{$owner->id}.{$grade->grade_item_id}.effective_score", 8);
    }

    $submission->update(['status' => 'released']);
    $gradebook->syncAssignmentGrade($submission);
    $this->actingAs($owner, 'sanctum');
    $this->getJson($results)->assertOk()->assertJsonPath('data.total_score', 8);
    $this->getJson($answers)->assertOk()->assertJsonPath('data.0.final_score', 8);
    $this->getJson("$answers/{$answer->id}")->assertOk()->assertJsonPath('data.final_score', 8);
    $this->getJson($versions)->assertOk()->assertJsonPath('data.0.rubric_grade.total_score', 8);
    $this->getJson($studentGrades)->assertOk()->assertJsonPath('data.items.0.score', 8);

    $this->actingAs($outsider, 'sanctum');
    foreach ([$results, $answers, "$answers/{$answer->id}", $versions, $studentGrades] as $path) {
        $this->getJson($path)->assertForbidden();
    }
});
