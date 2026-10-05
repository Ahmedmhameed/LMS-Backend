<?php

namespace Tests\Feature;

use App\Models\AiQuestionDraft;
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

class Phase1RemediationTest extends TestCase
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

    public function test_calling_approve_twice_on_ai_draft_returns_422_and_creates_one_question(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $draft = AiQuestionDraft::create([
            'topic_id' => $topic->id,
            'review_status' => 'pending',
            'generated_payload' => [
                'type' => 'mcq',
                'prompt' => 'What is 2+2?',
                'options' => ['A' => '3', 'B' => '4'],
                'correct_option' => 'B',
                'points' => 5,
            ],
        ]);

        $this->actingAs($teacher, 'sanctum');

        // First approval call
        $response1 = $this->postJson("/api/v1/ai-drafts/{$draft->id}/approve");
        $response1->assertStatus(201);
        $this->assertEquals(1, Question::where('topic_id', $topic->id)->count());

        // Second approval call should return 422
        $response2 = $this->postJson("/api/v1/ai-drafts/{$draft->id}/approve");
        $response2->assertStatus(422);

        // Confirm exactly one Question exists
        $this->assertEquals(1, Question::where('topic_id', $topic->id)->count());
    }

    public function test_deleting_question_with_student_answers_returns_409(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');

        $question = Question::factory()->for($topic)->mcq()->approved()->create();
        $submission = Submission::factory()->for($assignment)->forStudent($student)->create();
        Answer::factory()->for($submission)->forQuestion($question)->create();

        $this->actingAs($teacher, 'sanctum');

        $response = $this->deleteJson("/api/v1/questions/{$question->id}");
        $response->assertStatus(409);

        $this->assertDatabaseHas('questions', ['id' => $question->id]);
    }

    public function test_deleting_question_without_student_answers_returns_204(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $question = Question::factory()->for($topic)->mcq()->approved()->create();

        $this->actingAs($teacher, 'sanctum');

        $response = $this->deleteJson("/api/v1/questions/{$question->id}");
        $response->assertStatus(204);

        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
    }
}
