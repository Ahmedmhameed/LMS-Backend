<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\Enrollment\BulkEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BulkEnrollmentController extends Controller
{
    public function __construct(protected BulkEnrollmentService $bulkEnrollmentService) {}

    public function preview(Request $request, Course $course): JsonResponse
    {
        $this->authorize('manageEnrollment', $course);

        $validated = $request->validate([
            'file' => ['nullable', 'file', 'max:5120'], // Max 5MB
            'csv_content' => ['nullable', 'string', 'max:500000'], // Max 500KB
        ]);

        $csvContent = '';
        if ($request->hasFile('file')) {
            $rawFileContent = file_get_contents($request->file('file')->getRealPath());
            $csvContent = $rawFileContent !== false ? $rawFileContent : '';
        } elseif (! empty($validated['csv_content'])) {
            $csvContent = $validated['csv_content'];
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Either CSV file or csv_content string must be provided.',
            ], 422);
        }

        try {
            $preview = $this->bulkEnrollmentService->previewCsv($course, $csvContent);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $preview,
        ]);
    }

    public function import(Request $request, Course $course): JsonResponse
    {
        $this->authorize('manageEnrollment', $course);

        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:500'],
            'rows.*.email' => ['required', 'string', 'email', 'max:255'],
            'rows.*.name' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->bulkEnrollmentService->executeEnrollment($course, $validated['rows']);

        return response()->json([
            'success' => true,
            'message' => "Bulk enrollment completed. Enrolled {$result['enrolled']} students.",
            'data' => $result,
        ]);
    }


}
