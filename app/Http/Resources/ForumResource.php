<?php

namespace App\Http\Resources;

use App\Models\Forum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Forum
 */
class ForumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'title' => $this->title,
            'description' => $this->description,
            'is_pinned' => $this->is_pinned,
            'threads_count' => $this->threads_count ?? ($this->relationLoaded('threads') ? $this->threads->count() : $this->threads()->count()),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
