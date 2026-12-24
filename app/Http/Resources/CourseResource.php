<?php

namespace App\Http\Resources;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Course
 */
class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'ai_grading_mode' => $this->ai_grading_mode?->value,
            'teacher_id' => $this->teacher_id,
            'teacher' => $this->whenLoaded('teacher', fn () => [
                'id' => $this->teacher->id,
                'name' => $this->teacher->name,
                'email' => $this->teacher->email,
            ]),
            'status' => $this->status,
            'visibility' => $this->visibility?->value,
            'enrollment_mode' => $this->enrollment_mode?->value,
            'user_enrollment_status' => $this->user_enrollment_status ?? $this->whenPivotLoaded(
                'course_user',
                fn () => $this->resource->getRelation('pivot')->getAttribute('status'),
            ),
            'published_at' => $this->published_at?->toISOString(),
            'archived_at' => $this->archived_at?->toISOString(),
            'certificate_enabled' => (bool) $this->certificate_enabled,
            'completion_min_progress_percent' => $this->completion_min_progress_percent !== null ? (float) $this->completion_min_progress_percent : 100.0,
            'completion_min_grade_percent' => $this->completion_min_grade_percent !== null ? (float) $this->completion_min_grade_percent : null,
            'students_count' => $this->when($this->students_count !== null, $this->students_count),
            'topics_count' => $this->when($this->topics_count !== null, $this->topics_count),
            'assignments_count' => $this->when($this->assignments_count !== null, $this->assignments_count),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
