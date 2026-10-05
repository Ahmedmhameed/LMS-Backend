<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\AssignmentSubmissionFile
 */
class SubmissionFileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'submission_version_id' => $this->submission_version_id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'download_url' => "/api/v1/submission-files/{$this->id}/download",
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
