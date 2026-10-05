<?php

namespace App\Services;

use App\Enums\AiDraftReviewStatus;
use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Models\AiQuestionDraft;
use App\Models\Question;
use App\Models\Topic;

class AiDraftService
{
    public function approve(Topic $topic, AiQuestionDraft $draft, ?int $userId = null): Question
    {
        if ($draft->review_status !== AiDraftReviewStatus::Pending) {
            abort(422, 'Draft already processed.');
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($topic, $draft, $userId) {
            $payload = $draft->generated_payload ?? [];

            $question = Question::create([
                'topic_id' => $topic->id,
                'type' => $payload['type'] ?? 'short_answer',
                'prompt' => $payload['prompt'] ?? '',
                'options' => $payload['options'] ?? null,
                'correct_option' => $payload['correct_option'] ?? null,
                'model_answer' => $payload['model_answer'] ?? null,
                'rubric' => $payload['rubric'] ?? null,
                'points' => $payload['points'] ?? 1,
                'difficulty' => $payload['difficulty'] ?? null,
                'source' => QuestionSource::AiGenerated->value,
                'status' => QuestionStatus::Approved->value,
                'created_by' => $userId,
            ]);

            $draft->update([
                'review_status' => AiDraftReviewStatus::Approved->value,
                'reviewed_by' => $userId,
                'approved_by' => $userId,
                'approved_at' => now(),
            ]);

            return $question;
        });
    }

    public function reject(Topic $topic, AiQuestionDraft $draft, ?string $reason, ?int $userId = null): void
    {
        if ($draft->review_status !== AiDraftReviewStatus::Pending) {
            abort(422, 'Draft already processed.');
        }

        $draft->update([
            'review_status' => AiDraftReviewStatus::Rejected->value,
            'reviewed_by' => $userId,
            'rejection_reason' => $reason,
        ]);
    }
}
