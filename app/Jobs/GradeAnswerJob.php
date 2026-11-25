<?php

namespace App\Jobs;

use App\Enums\GradedBy;
use App\Models\AiGradingLog;
use App\Models\Answer;
use App\Services\AI\AIGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GradeAnswerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(public Answer $answer) {}

    public function handle(AIGatewayService $aiGateway): void
    {
        $start = microtime(true);

        $result = $aiGateway->gradeAnswer($this->answer->question, $this->answer);

        $latency = (int) ((microtime(true) - $start) * 1000);

        $this->answer->update([
            'ai_score' => $result->score,
            'ai_feedback' => $result->feedback,
            'ai_confidence' => $result->confidence,
            'graded_by' => GradedBy::Ai->value,
        ]);

        AiGradingLog::create([
            'answer_id' => $this->answer->id,
            'prompt_sent' => $result->prompt ?? '',
            'raw_response' => $result->rawResponse ?? [],
            'model_used' => $aiGateway->lastModelId() ?? '',
            'latency_ms' => $latency,
            'input_tokens' => $result->usage['input_tokens'] ?? null,
            'output_tokens' => $result->usage['output_tokens'] ?? null,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('AI answer grading job failed.', [
            'answer_id' => $this->answer->id,
            'exception' => $exception,
        ]);

        $this->answer->update([
            'ai_score' => 0,
            'ai_feedback' => 'AI evaluation failed. Please contact your teacher.',
            'graded_by' => GradedBy::Teacher->value,
        ]);
    }
}
