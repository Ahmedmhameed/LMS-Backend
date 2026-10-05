<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApiSubmissionFlowTest extends TestCase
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

    public function test_student_can_complete_full_submission_flow_via_api(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');

        $course->students()->attach($student->id);

        $question1 = Question::factory()->for($topic)->mcq()->approved()->create([
            'options' => ['A' => 'True', 'B' => 'False'],
            'correct_option' => 'A',
            'points' => 5,
        ]);
        $question2 = Question::factory()->for($topic)->mcq()->approved()->create([
            'options' => ['A' => 'Yes', 'B' => 'No'],
            'correct_option' => 'B',
            'points' => 10,
        ]);

        $token = $student->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);

        // 1. Create submission
        $response = $this->postJson("/api/v1/assignments/{$assignment->id}/submissions");
        $response->assertStatus(201);
        $submissionId = $response->json('data.id');
        $this->assertEquals('in_progress', $response->json('data.status'));

        // 2. Save answers
        $response = $this->putJson("/api/v1/submissions/{$submissionId}/answers", [
            'answers' => [
                ['question_id' => $question1->id, 'selected_option' => 'A'],
                ['question_id' => $question2->id, 'selected_option' => 'B'],
            ],
        ]);
        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data.answers'));

        $answer1 = Answer::where('submission_id', $submissionId)->where('question_id', $question1->id)->first();
        $this->assertEquals(5, $answer1->final_score);
        $this->assertEquals('system', $answer1->graded_by->value);

        // 3. Submit
        $response = $this->postJson("/api/v1/submissions/{$submissionId}/submit");
        $response->assertStatus(200);
        $this->assertEquals('submitted', $response->json('data.status'));

        $submission = Submission::find($submissionId);
        $this->assertEquals(SubmissionStatus::Submitted, $submission->status);

        // 4. Teacher releases grades
        $this->actingAs($teacher, 'sanctum');
        $response = $this->postJson("/api/v1/submissions/{$submissionId}/release");
        $response->assertStatus(200);
        $this->assertEquals('released', $response->json('data.status'));

        $submission->refresh();
        $this->assertEquals(SubmissionStatus::Released, $submission->status);

        // 5. Student views results
        $this->withHeader('Authorization', 'Bearer '.$token);
        $response = $this->getJson("/api/v1/submissions/{$submissionId}/results");
        $response->assertStatus(200);
        $this->assertEquals(15, $response->json('data.total_score'));
        $this->assertCount(2, $response->json('data.answers'));
    }

    public function test_student_cannot_view_results_before_release(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');

        $course->students()->attach($student->id);

        $question = Question::factory()->for($topic)->mcq()->approved()->create([
            'options' => ['A' => 'True', 'B' => 'False'],
            'correct_option' => 'A',
            'points' => 5,
        ]);

        $token = $student->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);

        $createResponse = $this->postJson("/api/v1/assignments/{$assignment->id}/submissions");
        $submissionId = $createResponse->json('data.id');

        $this->putJson("/api/v1/submissions/{$submissionId}/answers", [
            'answers' => [['question_id' => $question->id, 'selected_option' => 'A']],
        ]);

        $this->postJson("/api/v1/submissions/{$submissionId}/submit");

        $this->getJson("/api/v1/submissions/{$submissionId}/results")
            ->assertStatus(403);
    }
}
