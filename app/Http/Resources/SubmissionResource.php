<?php

namespace App\Http\Resources;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Submission
 */
class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canViewGrade = $request->user()?->can('viewReleasedResult', $this->resource) === true;

        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'assignment_title' => $this->whenLoaded('assignment', fn () => $this->assignment->title),
            'assignment' => $this->whenLoaded('assignment', fn () => [
                'id' => $this->assignment->id,
                'title' => $this->assignment->title,
                'course' => $this->assignment->relationLoaded('course') ? [
                    'id' => $this->assignment->course->id,
                    'name' => $this->assignment->course->name,
                ] : null,
            ]),
            'student_id' => $this->student_id,
            'student_name' => $this->whenLoaded('student', fn () => $this->student->name),
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'email' => $this->student->email,
            ]),
            'status' => $this->status->value,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'total_score' => $this->when($canViewGrade && $this->relationLoaded('answers'), fn () => $this->answers->sum(fn ($answer) => $answer->final_score ?? 0)),

            'answers_pending_ai' => $this->whenLoaded('answers', fn () => $this->answers->filter(fn ($a) => $a->final_score === null && ($a->question?->type->requiresAiGrading() ?? true))->count()),
            'answers' => $this->whenLoaded('answers', fn () => AnswerResource::collection($this->answers)),
        ];
    }
}
