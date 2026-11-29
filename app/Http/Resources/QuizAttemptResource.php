<?php

namespace App\Http\Resources;

use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin QuizAttempt
 */
class QuizAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $remainingSeconds = max(0, now()->diffInSeconds($this->expires_at, false));

        $user = $request->user();
        $canViewGrade = $user?->hasRole('admin')
            || $user?->id === $this->quiz->teacher_id
            || ($user?->id === $this->student_id && $this->status === 'released');

        return [
            'id' => $this->id,
            'quiz_id' => $this->quiz_id,
            'quiz_title' => $this->quiz->title,
            'student_id' => $this->student_id,
            'attempt_number' => $this->attempt_number,
            'status' => $this->status,
            'started_at' => $this->started_at?->toISOString(),
            'expires_at' => $this->expires_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'remaining_seconds' => $this->status === 'in_progress' ? $remainingSeconds : 0,
            'total_score' => $this->when($canViewGrade, $this->total_score),
            'answers_pending_ai' => $this->answers_pending_ai,
            'question_order' => $this->question_order,
            'answers' => $this->answers->map(function ($a) use ($canViewGrade) {
                return [
                    'id' => $a->id,
                    'question_id' => $a->question_id,
                    'answer_text' => $a->answer_text,
                    'selected_option' => $a->selected_option,
                ] + ($canViewGrade ? [
                    'final_score' => $a->final_score,
                    'ai_feedback' => $a->ai_feedback,
                    'teacher_feedback' => $a->teacher_feedback,
                    'graded_by' => $a->graded_by?->value ?? $a->graded_by,
                ] : []);
            }),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
