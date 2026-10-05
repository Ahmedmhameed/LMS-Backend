<?php

namespace Tests\Feature;

use App\Jobs\GenerateQuestionsJob;
use App\Models\AiQuestionDraft;
use App\Models\Course;
use App\Models\Topic;
use App\Models\User;
use App\Services\AI\AIGatewayService;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GenerateQuestionsJobIdempotencyTest extends TestCase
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

    private function teacherAndTopic(): array
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        return [$teacher, $topic];
    }

    public function test_normal_generation_creates_drafts_with_batch_id(): void
    {
        [$teacher, $topic] = $this->teacherAndTopic();
        $batchId = 'batch-uuid-1234';

        $aiGateway = Mockery::mock(AIGatewayService::class);
        $aiGateway->shouldReceive('generateQuestions')->once()->andReturn([
            ['prompt' => 'Question 1', 'type' => 'mcq'],
            ['prompt' => 'Question 2', 'type' => 'short_answer'],
        ]);

        $options = new GenerationOptions(count: 2, types: ['mcq', 'short_answer'], difficulty: 'easy', batchId: $batchId);
        $job = new GenerateQuestionsJob($topic, $options);
        $job->handle($aiGateway);

        $this->assertDatabaseCount('ai_question_drafts', 2);
        $this->assertDatabaseHas('ai_question_drafts', [
            'topic_id' => $topic->id,
            'generation_batch_id' => $batchId,
            'item_index' => 0,
        ]);
        $this->assertDatabaseHas('ai_question_drafts', [
            'topic_id' => $topic->id,
            'generation_batch_id' => $batchId,
            'item_index' => 1,
        ]);
    }

    public function test_duplicate_job_execution_or_worker_retry_is_idempotent(): void
    {
        [$teacher, $topic] = $this->teacherAndTopic();
        $batchId = 'batch-uuid-duplicate-test';

        $aiGateway = Mockery::mock(AIGatewayService::class);
        $aiGateway->shouldReceive('generateQuestions')->twice()->andReturn([
            ['prompt' => 'Question 1', 'type' => 'mcq'],
            ['prompt' => 'Question 2', 'type' => 'short_answer'],
        ]);

        $options = new GenerationOptions(count: 2, types: ['mcq', 'short_answer'], difficulty: 'easy', batchId: $batchId);
        $job = new GenerateQuestionsJob($topic, $options);

        // First execution
        $job->handle($aiGateway);
        $this->assertDatabaseCount('ai_question_drafts', 2);

        // Worker retry / duplicate execution with identical batchId
        $job->handle($aiGateway);

        // Assert no duplicate drafts created
        $this->assertDatabaseCount('ai_question_drafts', 2);
    }

    public function test_concurrent_generation_requests_have_distinct_batch_ids(): void
    {
        [$teacher, $topic] = $this->teacherAndTopic();

        $aiGateway = Mockery::mock(AIGatewayService::class);
        $aiGateway->shouldReceive('generateQuestions')->twice()->andReturn([
            ['prompt' => 'Question A', 'type' => 'mcq'],
        ]);

        $options1 = new GenerationOptions(count: 1, types: ['mcq'], difficulty: 'easy', batchId: 'batch-111');
        $options2 = new GenerationOptions(count: 1, types: ['mcq'], difficulty: 'easy', batchId: 'batch-222');

        (new GenerateQuestionsJob($topic, $options1))->handle($aiGateway);
        (new GenerateQuestionsJob($topic, $options2))->handle($aiGateway);

        $this->assertDatabaseCount('ai_question_drafts', 2);
        $this->assertDatabaseHas('ai_question_drafts', ['generation_batch_id' => 'batch-111']);
        $this->assertDatabaseHas('ai_question_drafts', ['generation_batch_id' => 'batch-222']);
    }

    public function test_approval_workflow_unaffected_by_batch_id(): void
    {
        [$teacher, $topic] = $this->teacherAndTopic();

        $draft = AiQuestionDraft::factory()->forTopic($topic)->pending()->create([
            'generation_batch_id' => 'batch-abc',
            'item_index' => 0,
            'generated_payload' => [
                'type' => 'mcq',
                'prompt' => 'What is 3 + 3?',
                'options' => ['A' => '5', 'B' => '6'],
                'correct_option' => 'B',
                'points' => 5,
            ],
        ]);

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/ai-drafts/{$draft->id}/approve")
            ->assertStatus(201);

        $draft->refresh();
        $this->assertEquals('approved', $draft->review_status->value);
        $this->assertDatabaseHas('questions', ['prompt' => 'What is 3 + 3?']);
    }
}
