<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubmissionVersionResource;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubmissionVersionController extends Controller
{
    public function index(Request $request, Submission $submission): JsonResponse
    {
        $user = $request->user();

        $this->authorize('view', $submission);

        $versions = $submission->versions()
            ->with(['files', 'rubricGrade.items'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => SubmissionVersionResource::collection($versions),
        ]);
    }
}
