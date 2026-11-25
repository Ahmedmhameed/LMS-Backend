<?php

namespace App\Jobs;

use App\Enums\ExtractionStatus;
use App\Models\Topic;
use App\Services\AI\AIGatewayService;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GenerateQuestionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        public Topic $topic,
        public GenerationOptions $options,
    ) {}

    public function handle(AIGatewayService $aiGateway): void
    {
        $questions = $aiGateway->generateQuestions($this->topic, $this->options);
        $batchId = $this->options->batchId ?? (string) Str::uuid();

        foreach ($questions as $index => $questionData) {
            $this->topic->aiQuestionDrafts()->firstOrCreate(
                [
                    'generation_batch_id' => $batchId,
                    'item_index' => $index,
                ],
                [
                    'generated_payload' => $questionData,
                    'review_status' => 'pending',
                ]
            );
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('AI question generation job failed.', [
            'topic_id' => $this->topic->id,
            'exception' => $exception,
        ]);

        $this->topic->update([
            'extraction_status' => ExtractionStatus::Failed,
            'extraction_error' => 'AI question generation failed. Please try again later.',
        ]);
    }
}
