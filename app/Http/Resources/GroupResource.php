<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Group
 */
class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'name' => $this->name,
            'description' => $this->description,
            'members_count' => $this->members_count ?? ($this->relationLoaded('members') ? $this->members->count() : $this->members()->count()),
            'members' => $this->whenLoaded('members', function () {
                return $this->members->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'email' => $m->email,
                ]);
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
