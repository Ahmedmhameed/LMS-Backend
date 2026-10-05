<?php

namespace Tests\Feature;

use App\Jobs\GenerateQuestionsJob;
use App\Jobs\GradeAnswerJob;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Topic;
use App\Services\AI\AIGatewayService;
use App\Services\DTOs\AIGradingResult;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class QueueJobReliabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_grade_answer_job_executes_successfully(): void
    {
        $question = Question::factory()->create(['points' => 10]);
        $answer = Answer::factory()->create(['question_id' => $question->id]);

        $aiGateway = Mockery::mock(AIGatewayService::class);
        $aiGateway->shouldReceive('gradeAnswer')->once()->andReturn(new AIGradingResult(
            score: 8.5,
            feedback: 'Good work',
            confidence: 0.9,
            prompt: 'Prompt text',
            rawResponse: ['choices' => []],
            usage: ['input_tokens' => 100, 'output_tokens' => 50]
        ));
        $aiGateway->shouldReceive('lastModelId')->andReturn('gpt-4o');

        $job = new GradeAnswerJob($answer);
        $job->handle($aiGateway);

        $answer->refresh();
        $this->assertEquals(8.5, $answer->ai_score);
        $this->assertEquals('Good work', $answer->ai_feedback);
        $this->assertDatabaseHas('ai_grading_logs', ['answer_id' => $answer->id]);
    }

    public function test_grade_answer_job_failed_hook_updates_answer_state(): void
    {
        $answer = Answer::factory()->create(['ai_score' => 0]);

        $job = new GradeAnswerJob($answer);
        $job->failed(new \RuntimeException('AI Service Unreachable'));

        $answer->refresh();
        $this->assertEquals(0, $answer->ai_score);
        $this->assertStringContainsString('AI evaluation failed: AI Service Unreachable', $answer->ai_feedback);
    }

    public function test_generate_questions_job_failed_hook_updates_topic_state(): void
    {
        $topic = Topic::factory()->create();

        $job = new GenerateQuestionsJob($topic, new GenerationOptions);
        $job->failed(new \RuntimeException('Rate limit exceeded'));

        $topic->refresh();
        $this->assertEquals('failed', $topic->extraction_status->value);
        $this->assertStringContainsString('AI Question Generation failed: Rate limit exceeded', $topic->extraction_error);
    }
}
