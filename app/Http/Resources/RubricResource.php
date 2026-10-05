<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Rubric
 */
class RubricResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'assignment_id' => $this->assignment_id,
            'name' => $this->name,
            'description' => $this->description,
            'criteria' => $this->whenLoaded('criteria', function () {
                return $this->criteria->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'description' => $c->description,
                    'weight' => $c->weight,
                    'position' => $c->position,
                    'levels' => $c->levels->map(fn ($l) => [
                        'id' => $l->id,
                        'name' => $l->name,
                        'description' => $l->description,
                        'points' => $l->points,
                        'position' => $l->position,
                    ]),
                ]);
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
