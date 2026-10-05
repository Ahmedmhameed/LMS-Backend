<?php

namespace App\Http\Resources;

use App\Models\CourseCompletion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CourseCompletion
 */
class CourseCompletionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'course_id' => $this->course_id,
            'completed_at' => $this->completed_at?->toISOString(),
            'final_grade_percent' => $this->final_grade_percent,
            'final_letter_grade' => $this->final_letter_grade,
            'requirements_snapshot' => $this->requirements_snapshot,
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'email' => $this->student->email,
            ]),
            'course' => $this->whenLoaded('course', fn () => [
                'id' => $this->course->id,
                'name' => $this->course->name,
                'code' => $this->course->code,
            ]),
            'certificate' => new CertificateResource($this->whenLoaded('certificate')),
        ];
    }
}
