<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use App\Services\Grading\ObjectiveGraderService;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class Phase2GradingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->registerPermissions(app(Gate::class));

        foreach (['admin', 'teacher', 'student'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
    }

    private function setupCourseAndAssignment(): array
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $course->students()->attach($student);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'status' => AssignmentStatus::Published->value,
        ]);

        $topic = Topic::factory()->create(['course_id' => $course->id]);

        return [$teacher, $student, $assignment, $topic];
    }

    public function test_objective_grader_uses_points_override_when_available(): void
    {
        [$teacher, $student, $assignment, $topic] = $this->setupCourseAndAssignment();

        $question = Question::factory()->create([
            'topic_id' => $topic->id,
            'type' => 'mcq',
            'points' => 5,
            'correct_option' => 'A',
            'options' => ['A' => 'Opt A', 'B' => 'Opt B'],
        ]);

        // Attach with 10-point override
        $assignment->questions()->attach($question->id, [
            'order' => 1,
            'points_override' => 10,
        ]);

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);

        $answer = Answer::create([
            'submission_id' => $submission->id,
            'question_id' => $question->id,
            'selected_option' => 'A',
        ]);

        $service = app(ObjectiveGraderService::class);
        $service->grade($answer);

        $answer->refresh();
        $this->assertEquals(10, $answer->final_score);
    }

    public function test_teacher_override_score_priority_in_answer_resource(): void
    {
        [$teacher, $student, $assignment, $topic] = $this->setupCourseAndAssignment();

        $question = Question::factory()->create([
            'topic_id' => $topic->id,
            'type' => 'short_answer',
            'points' => 10,
        ]);
        $assignment->questions()->attach($question->id);

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);

        // Answer has AI score 5, but teacher overrides with 9 (final_score is null before release)
        $answer = Answer::create([
            'submission_id' => $submission->id,
            'question_id' => $question->id,
            'answer_text' => 'Student response',
            'ai_score' => 5,
            'teacher_score' => 9,
            'final_score' => null,
        ]);

        $resource = (new \App\Http\Resources\AnswerResource($answer))->resolve((clone request())->setUserResolver(fn () => $teacher));

        $this->assertEquals(9, $resource['score']);
    }


    public function test_decimal_score_is_not_truncated_in_submission_resource(): void
    {
        [$teacher, $student, $assignment, $topic] = $this->setupCourseAndAssignment();

        $question = Question::factory()->create([
            'topic_id' => $topic->id,
            'type' => 'essay',
            'points' => 10,
        ]);
        $assignment->questions()->attach($question->id);

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => SubmissionStatus::Released->value,
        ]);

        Answer::create([
            'submission_id' => $submission->id,
            'question_id' => $question->id,
            'answer_text' => 'Student essay',
            'final_score' => 7.5,
        ]);

        $response = $this->actingAs($student, 'sanctum')
            ->getJson("/api/v1/submissions/{$submission->id}/results");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_score', 7.5);
    }

    public function test_grade_release_succeeds_on_answerless_submission(): void
    {
        [$teacher, $student, $assignment, $topic] = $this->setupCourseAndAssignment();

        // Submission with zero answers (e.g. file attempt)
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => SubmissionStatus::Submitted->value,
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/submissions/{$submission->id}/release");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'released');
    }
}
