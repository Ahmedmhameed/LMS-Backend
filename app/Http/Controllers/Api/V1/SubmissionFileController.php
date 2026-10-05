<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmissionFile;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionFileController extends Controller
{
    public function __construct(protected FileStorageService $fileStorageService) {}

    public function download(Request $request, AssignmentSubmissionFile $file): StreamedResponse
    {
        Gate::authorize('download', $file);

        return $this->fileStorageService->streamSubmissionFile($file);
    }
}
