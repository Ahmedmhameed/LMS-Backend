<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SubmissionIntegrityTest extends TestCase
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

    private function studentAndAssignment(): array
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

        return [$student, $assignment];
    }

    public function test_normal_submission_creation(): void
    {
        [$student, $assignment] = $this->studentAndAssignment();

        $response = $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_repeated_submission_creation_returns_existing_record(): void
    {
        [$student, $assignment] = $this->studentAndAssignment();

        $res1 = $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignment->id}/submissions")
            ->assertStatus(201);

        $res2 = $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignment->id}/submissions")
            ->assertStatus(201);

        $this->assertEquals($res1->json('data.id'), $res2->json('data.id'));
        $this->assertDatabaseCount('submissions', 1);
    }

    public function test_database_level_unique_constraint_prevents_duplicate_rows(): void
    {
        [$student, $assignment] = $this->studentAndAssignment();

        Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);

        $this->expectException(QueryException::class);

        // Direct raw insert bypasses eloquent firstOrCreate to test DB constraint
        Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_finalized_submission_cannot_be_resubmitted_or_timestamp_overwritten(): void
    {
        [$student, $assignment] = $this->studentAndAssignment();

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);

        // First valid submission
        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/submissions/{$submission->id}/submit")
            ->assertStatus(200);

        $submission->refresh();
        $originalSubmittedAt = $submission->submitted_at;
        $this->assertNotNull($originalSubmittedAt);
        $this->assertEquals('submitted', $submission->status->value);

        // Advance time and attempt repeat submit
        $this->travel(10)->minutes();

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/submissions/{$submission->id}/submit")
            ->assertStatus(403); // SubmissionPolicy rejects submit when status is already submitted

        $submission->refresh();
        $this->assertEquals($originalSubmittedAt->toDateTimeString(), $submission->submitted_at->toDateTimeString());
    }

    public function test_resubmission_blocked_when_graded_or_released(): void
    {
        [$student, $assignment] = $this->studentAndAssignment();
        $topic = Topic::factory()->create(['course_id' => $assignment->course_id]);
        $question = Question::factory()->create(['topic_id' => $topic->id]);
        $assignment->questions()->attach($question);

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => SubmissionStatus::Released->value,
            'submitted_at' => now()->subDay(),
        ]);

        // Student attempts to submit answers again
        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/submissions/{$submission->id}/submit")
            ->assertStatus(403);

        // Student attempts to update answers
        $this->actingAs($student, 'sanctum')
            ->putJson("/api/v1/submissions/{$submission->id}/answers", [
                'answers' => [
                    ['question_id' => $question->id, 'selected_option' => 'A'],
                ],
            ])
            ->assertStatus(403);
    }

    public function test_autosave_works_while_in_progress(): void
    {
        [$student, $assignment] = $this->studentAndAssignment();
        $topic = Topic::factory()->create(['course_id' => $assignment->course_id]);
        $question = Question::factory()->create([
            'topic_id' => $topic->id,
            'type' => \App\Enums\QuestionType::MultipleChoice->value,
            'points' => 5,
        ]);
        $assignment->questions()->attach($question);

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($student, 'sanctum')
            ->putJson("/api/v1/submissions/{$submission->id}/answers", [
                'answers' => [
                    [
                        'question_id' => $question->id,
                        'selected_option' => 'A',
                    ],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('message', 'Answers saved.');

        $this->assertDatabaseHas('answers', [
            'submission_id' => $submission->id,
            'question_id' => $question->id,
            'selected_option' => 'A',
        ]);
    }

    public function test_cross_assignment_answer_injection_is_rejected(): void
    {
        [$student, $assignment] = $this->studentAndAssignment();
        $topic = Topic::factory()->create(['course_id' => $assignment->course_id]);
        
        $validQuestion = Question::factory()->create(['topic_id' => $topic->id]);
        $assignment->questions()->attach($validQuestion);

        // Question belonging to another assignment/topic
        $otherTopic = Topic::factory()->create();
        $unrelatedQuestion = Question::factory()->create(['topic_id' => $otherTopic->id]);

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);

        $response = $this->actingAs($student, 'sanctum')
            ->putJson("/api/v1/submissions/{$submission->id}/answers", [
                'answers' => [
                    [
                        'question_id' => $unrelatedQuestion->id,
                        'selected_option' => 'A',
                    ],
                ],
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseMissing('answers', [
            'submission_id' => $submission->id,
            'question_id' => $unrelatedQuestion->id,
        ]);
    }

    public function test_student_index_does_not_leak_draft_assignments(): void
    {
        [$student, $publishedAssignment] = $this->studentAndAssignment();

        $draftAssignment = Assignment::factory()->create([
            'course_id' => $publishedAssignment->course_id,
            'teacher_id' => $publishedAssignment->teacher_id,
            'status' => AssignmentStatus::Draft->value,
        ]);

        $response = $this->actingAs($student, 'sanctum')
            ->getJson('/api/v1/student/assignments');

        $response->assertStatus(200);
        
        $ids = collect($response->json('data'))->pluck('id')->toArray();
        $this->assertContains($publishedAssignment->id, $ids);
        $this->assertNotContains($draftAssignment->id, $ids);
    }

    public function test_unauthorized_submission_creation_does_not_persist_record(): void
    {
        // Student NOT enrolled in the course
        $teacher = User::factory()->create()->syncRoles('teacher');
        $unenrolledStudent = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'status' => AssignmentStatus::Published->value,
        ]);

        $response = $this->actingAs($unenrolledStudent, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(403);

        $this->assertDatabaseMissing('submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $unenrolledStudent->id,
        ]);
    }
}

