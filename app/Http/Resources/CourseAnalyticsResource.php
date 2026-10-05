<?php

namespace App\Http\Resources;

use App\Models\Course;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Course
 */
class CourseAnalyticsResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'labels' => $this->labels ?? [],
            'datasets' => $this->datasets ?? [],
            'summary' => $this->summary ?? [],
        ];
    }
}
