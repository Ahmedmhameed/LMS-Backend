<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\AssignmentSubmissionVersion
 */
class SubmissionVersionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canViewGrade = $request->user()?->can('viewReleasedResult', $this->submission) === true;

        return [
            'id' => $this->id,
            'submission_id' => $this->submission_id,
            'version_number' => $this->version_number,
            'submission_text' => $this->submission_text,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'is_late' => $this->is_late,
            'late_duration_minutes' => $this->late_duration_minutes,
            'applied_penalty_points' => $this->when($canViewGrade, $this->applied_penalty_points),
            'status' => $this->status,
            'files' => SubmissionFileResource::collection($this->whenLoaded('files')),
            'rubric_grade' => $this->when($canViewGrade && $this->relationLoaded('rubricGrade') && $this->rubricGrade !== null, function () {
                return [
                    'id' => $this->rubricGrade->id,
                    'total_score' => $this->rubricGrade->total_score,
                    'graded_at' => $this->rubricGrade->graded_at?->toIso8601String(),
                    'items' => $this->rubricGrade->items->map(fn ($i) => [
                        'criterion_name' => $i->criterion_name,
                        'level_name' => $i->level_name,
                        'points_awarded' => $i->points_awarded,
                        'feedback' => $i->feedback,
                    ]),
                ];
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
