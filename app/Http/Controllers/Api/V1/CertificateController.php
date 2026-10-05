<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CertificateResource;
use App\Models\Certificate;
use App\Services\Academic\CertificatePdfService;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function __construct(protected CertificatePdfService $pdfService) {}

    public function show(Request $request, Certificate $certificate)
    {
        $this->authorize('view', $certificate);

        return new CertificateResource($certificate);
    }

    public function download(Request $request, Certificate $certificate)
    {
        $this->authorize('download', $certificate);

        if ($certificate->status === 'revoked') {
            abort(403, 'This certificate has been revoked and cannot be downloaded.');
        }

        $pdfOutput = $this->pdfService->generatePdf($certificate);

        $filename = 'Certificate-'.$certificate->certificate_number.'.pdf';

        return response($pdfOutput, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function verify(string $certificateNumber)
    {
        $certificate = Certificate::where('certificate_number', $certificateNumber)->first();

        if (! $certificate) {
            return response()->json([
                'is_valid' => false,
                'message' => 'Certificate not found or invalid certificate number.',
            ], 404);
        }

        return response()->json([
            'is_valid' => $certificate->status === 'active',
            'certificate_number' => $certificate->certificate_number,
            'student_name' => $certificate->student_name_snapshot,
            'course_name' => $certificate->course_name_snapshot,
            'issued_at' => $certificate->issued_at?->toISOString(),
            'status' => $certificate->status,
            'revoked_at' => $certificate->revoked_at?->toISOString(),
            'revocation_reason' => $certificate->status === 'revoked' ? $certificate->revocation_reason : null,
        ]);
    }

    public function revoke(Request $request, Certificate $certificate)
    {
        $this->authorize('revoke', $certificate);

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if ($certificate->status === 'revoked') {
            return response()->json([
                'message' => 'Certificate is already revoked.',
            ], 422);
        }

        $certificate->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revocation_reason' => $request->reason,
        ]);

        return new CertificateResource($certificate);
    }

    public function myCertificates(Request $request)
    {
        $user = $request->user();

        $certificates = Certificate::where('student_id', $user->id)
            ->latest('issued_at')
            ->get();

        return CertificateResource::collection($certificates);
    }
}
