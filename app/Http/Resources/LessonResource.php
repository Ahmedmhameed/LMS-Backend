<?php

namespace App\Http\Resources;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lesson
 */
class LessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isCompleted = false;

        if ($user && $user->hasRole('student')) {
            $isCompleted = $this->is_completed ?? $this->completions()
                ->where('student_id', $user->id)
                ->where('status', 'completed')
                ->exists();
        }

        return [
            'id' => $this->id,
            'module_id' => $this->module_id,
            'title' => $this->title,
            'description' => $this->description,
            'content' => $this->content,
            'type' => $this->type,
            'order' => $this->order,
            'status' => $this->status,
            'is_visible' => $this->is_visible,
            'is_required' => $this->is_required,
            'estimated_duration_minutes' => $this->estimated_duration_minutes,
            'video_url' => $this->video_url,
            'embed_code' => $this->embed_code,
            'is_completed' => $isCompleted,
            'resources' => ResourceResource::collection($this->whenLoaded('resources')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
