<?php

namespace App\Http\Resources;

use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Answer
 */
class AnswerReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $answer = $this->resource instanceof Answer ? $this->resource : null;

        $questionSnapshot = $this->whenLoaded('question', fn () => [
            'id' => $this->question->id,
            'prompt' => $this->question->prompt,
            'type' => $this->question->type->value,
            'points' => $this->question->points,
            'model_answer' => $this->question->model_answer,
            'rubric' => $this->question->rubric,
        ]);

        return [
            'id' => $this->id,
            'submission_id' => $this->submission_id,
            'question_id' => $this->question_id,
            'question' => $questionSnapshot,
            'answer_text' => $this->answer_text,
            'selected_option' => $this->selected_option,
            'ai_score' => $this->ai_score,
            'ai_feedback' => $this->ai_feedback,
            'ai_confidence' => $this->ai_confidence,
            'teacher_score' => $this->teacher_score,
            'teacher_feedback' => $this->teacher_feedback,
            'final_score' => $this->final_score,
            'graded_by' => $this->graded_by?->value,
            'reviewed_by' => $this->reviewed_by,
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer?->name),
        ];
    }
}
