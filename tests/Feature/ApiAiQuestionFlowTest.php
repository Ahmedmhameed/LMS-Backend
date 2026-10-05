<?php

namespace Tests\Feature;

use App\Jobs\GenerateQuestionsJob;
use App\Models\AiQuestionDraft;
use App\Models\Course;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApiAiQuestionFlowTest extends TestCase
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

    private function teacher(): User
    {
        return User::factory()->create()->syncRoles('teacher');
    }

    public function test_generate_dispatches_job_queued_not_synchronous(): void
    {
        Queue::fake();

        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/ai-questions/generate", [
                'count' => 3,
                'types' => ['mcq', 'short_answer'],
                'difficulty' => 'easy',
            ])
            ->assertStatus(202);

        Queue::assertPushed(GenerateQuestionsJob::class, function (GenerateQuestionsJob $job) use ($topic) {
            return $job->topic->id === $topic->id
                && $job->options instanceof GenerationOptions
                && $job->options->count === 3
                && $job->options->difficulty === 'easy';
        });
    }

    public function test_generate_is_forbidden_for_non_owner(): void
    {
        Queue::fake();

        $teacher = $this->teacher();
        $other = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $this->actingAs($other, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/ai-questions/generate", [
                'count' => 1,
                'types' => ['mcq'],
                'difficulty' => 'easy',
            ])
            ->assertStatus(403);

        Queue::assertNothingPushed();
    }

    public function test_drafts_list_returns_pending_drafts_for_owner(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        AiQuestionDraft::factory()->forTopic($topic)->pending()->create();
        AiQuestionDraft::factory()->forTopic($topic)->pending()->create();
        AiQuestionDraft::factory()->forTopic($topic)->approved()->create();

        $this->actingAs($teacher, 'sanctum')
            ->getJson("/api/v1/topics/{$topic->id}/ai-questions/drafts")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    ['id', 'topic_id', 'review_status', 'generated_payload'],
                ],
            ]);
    }

    public function test_approve_draft_creates_real_question_row(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $draft = AiQuestionDraft::factory()->forTopic($topic)->pending()->create([
            'generated_payload' => [
                'type' => 'mcq',
                'prompt' => 'What is 2 + 2?',
                'options' => ['A' => '3', 'B' => '4'],
                'correct_option' => 'B',
                'model_answer' => '4',
                'rubric' => ['Correct sum'],
                'points' => 5,
                'difficulty' => 'easy',
            ],
        ]);

        $this->assertDatabaseCount('questions', 0);

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/ai-drafts/{$draft->id}/approve")
            ->assertStatus(201)
            ->assertJsonPath('data.prompt', 'What is 2 + 2?')
            ->assertJsonPath('data.type', 'mcq')
            ->assertJsonPath('data.points', 5)
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.source', 'ai_generated');

        $this->assertDatabaseCount('questions', 1);

        $question = Question::first();
        $this->assertEquals($topic->id, $question->topic_id);
        $this->assertEquals('mcq', $question->type->value);
        $this->assertEquals('What is 2 + 2?', $question->prompt);
        $this->assertEquals(5, $question->points);
        $this->assertEquals('B', $question->correct_option);
        $this->assertEquals($teacher->id, $question->created_by);

        $draft->refresh();
        $this->assertEquals('approved', $draft->review_status->value);
        $this->assertEquals($teacher->id, $draft->approved_by);
        $this->assertEquals($teacher->id, $draft->reviewed_by);
    }

    public function test_approve_is_forbidden_for_other_teacher(): void
    {
        $teacher = $this->teacher();
        $other = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $draft = AiQuestionDraft::factory()->forTopic($topic)->pending()->create();

        $this->actingAs($other, 'sanctum')
            ->postJson("/api/v1/ai-drafts/{$draft->id}/approve")
            ->assertStatus(403);

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_reject_draft_updates_status_and_reason(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $draft = AiQuestionDraft::factory()->forTopic($topic)->pending()->create();

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/ai-drafts/{$draft->id}/reject", [
                'reason' => 'Inappropriate content',
            ])
            ->assertStatus(200)
            ->assertJsonPath('review_status', 'rejected');

        $draft->refresh();
        $this->assertEquals('rejected', $draft->review_status->value);
        $this->assertEquals('Inappropriate content', $draft->rejection_reason);
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_curriculum_upload_extracts_and_stores_file(): void
    {
        Storage::fake('local');

        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('syllabus.txt', "Introduction to Calculus\nLimits and Continuity", 'text/plain');

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.id', $topic->id);

        $topic->refresh();
        $this->assertStringContainsString('Calculus', $topic->curriculum_text);
        $this->assertNotNull($topic->curriculum_file_path);
        Storage::disk('local')->assertExists($topic->curriculum_file_path);
    }
}
