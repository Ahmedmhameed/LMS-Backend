<?php

namespace App\Http\Resources;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Certificate
 */
class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'certificate_number' => $this->certificate_number,
            'student_id' => $this->student_id,
            'course_id' => $this->course_id,
            'completion_id' => $this->completion_id,
            'student_name' => $this->student_name_snapshot,
            'course_name' => $this->course_name_snapshot,
            'issued_at' => $this->issued_at?->toISOString(),
            'status' => $this->status,
            'revoked_at' => $this->revoked_at?->toISOString(),
            'revocation_reason' => $this->revocation_reason,
            'download_url' => route('api.certificates.download', $this->id),
            'verification_url' => route('api.certificates.verify', $this->certificate_number),
        ];
    }
}
