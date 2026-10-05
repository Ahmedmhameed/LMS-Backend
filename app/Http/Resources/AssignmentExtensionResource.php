<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\AssignmentExtension
 */
class AssignmentExtensionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'student_id' => $this->student_id,
            'student_name' => $this->student?->name,
            'group_id' => $this->group_id,
            'group_name' => $this->group?->name,
            'extended_due_at' => $this->extended_due_at?->toIso8601String(),
            'reason' => $this->reason,
            'created_by' => $this->created_by,
            'creator_name' => $this->creator?->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
