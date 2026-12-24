<?php

namespace App\Http\Resources;

use App\Models\AiQuestionDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiQuestionDraft
 */
class AiQuestionDraftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'topic_id' => $this->topic_id,
            'review_status' => $this->review_status->value,
            'generated_payload' => $this->when($request->user()?->can('view', $this->resource) === true, fn () => $this->generated_payload),
            'rejection_reason' => $this->rejection_reason,
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer?->name),
            'approver' => $this->whenLoaded('approver', fn () => $this->approver?->name),
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
        ];
    }
}
