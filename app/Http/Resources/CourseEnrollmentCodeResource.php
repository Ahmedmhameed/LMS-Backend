<?php

namespace App\Http\Resources;

use App\Models\CourseEnrollmentCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CourseEnrollmentCode
 */
class CourseEnrollmentCodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'code' => $this->code,
            'expires_at' => $this->expires_at?->toISOString(),
            'max_uses' => $this->max_uses,
            'uses_count' => $this->uses_count,
            'is_active' => $this->is_active,
            'is_valid' => $this->isValid(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
