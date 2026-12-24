<?php

namespace App\Http\Resources;

use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Answer
 */
class AnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canViewGrade = $request->user()?->can('viewReleasedResult', $this->submission) === true;

        $score = $this->final_score ?? $this->teacher_score ?? $this->ai_score ?? 0;

        $feedback = $this->teacher_feedback ?? $this->ai_feedback ?? '';

        $questionSnapshot = $this->whenLoaded('question', fn () => [
            'id' => $this->question->id,
            'prompt' => $this->question->prompt,
            'type' => $this->question->type->value,
            'points' => $this->question->points,
        ]);

        return [
            'id' => $this->id,
            'submission_id' => $this->submission_id,
            'question_id' => $this->question_id,
            $this->mergeWhen($canViewGrade, [
                'score' => $score,
                'final_score' => $this->final_score ?? $score,
                'ai_score' => $this->ai_score,
                'ai_feedback' => $this->ai_feedback,
                'teacher_score' => $this->teacher_score,
                'teacher_feedback' => $this->teacher_feedback,
                'feedback' => $feedback,
                'graded_by' => $this->when(
                    $request->user()?->hasRole('admin') || $request->user()?->hasRole('teacher'),
                    $this->graded_by?->value
                ),
            ]),
            'question' => $questionSnapshot,
            'answer_text' => $this->answer_text,
            'selected_option' => $this->selected_option,
        ];
    }
}
