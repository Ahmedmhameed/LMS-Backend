<?php

namespace App\Http\Resources;

use App\Models\Assignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Assignment
 */
class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'teacher_id' => $this->teacher_id,
            'title' => $this->title,
            'course' => $this->whenLoaded('course', fn () => [
                'id' => $this->course->id,
                'name' => $this->course->name,
            ]),
            'description' => $this->description,
            'due_at' => $this->due_at,
            'ai_grading_mode' => $this->ai_grading_mode?->value,
            'status' => $this->status?->value,
            'questions_count' => $this->when($this->questions_count !== null, $this->questions_count),
            'submissions_count' => $this->when($this->submissions_count !== null, $this->submissions_count),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'questions' => $this->whenLoaded('questions', fn () => QuestionResource::collection($this->questions->sortBy('pivot.order')->values())),
        ];
    }
}
