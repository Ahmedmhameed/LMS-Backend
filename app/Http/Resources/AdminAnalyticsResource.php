<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminAnalyticsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'range' => $this->resource['range'] ?? null,
            'stats' => $this->resource['stats'] ?? null,
            'ai_metrics' => $this->resource['ai_metrics'] ?? null,
            'course_override_rates' => $this->resource['course_override_rates'] ?? [],
            'time_series' => $this->resource['time_series'] ?? [],
            'courses' => $this->resource['courses'] ?? [],
        ];
    }
}
