<?php

namespace App\Http\Resources;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Quiz
 */
class QuizResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'teacher_id' => $this->teacher_id,
            'title' => $this->title,
            'description' => $this->description,
            'duration_minutes' => $this->duration_minutes,
            'available_from' => $this->available_from?->toISOString(),
            'available_until' => $this->available_until?->toISOString(),
            'max_attempts' => $this->max_attempts,
            'passing_grade_percent' => $this->passing_grade_percent,
            'shuffle_questions' => $this->shuffle_questions,
            'ai_grading_mode' => $this->ai_grading_mode,
            'status' => $this->status,
            'is_available' => $this->isAvailable(),
            'questions_count' => $this->questions_count ?? ($this->relationLoaded('questions') ? $this->questions->count() : $this->questions()->count()),
            'questions' => QuestionResource::collection($this->whenLoaded('questions')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
