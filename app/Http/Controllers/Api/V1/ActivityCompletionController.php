<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Module;
use App\Models\Resource;
use App\Services\Progress\ActivityCompletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityCompletionController extends Controller
{
    public function __construct(
        protected ActivityCompletionService $completionService
    ) {}

    public function courseProgress(Request $request, Course $course): JsonResponse
    {
        $this->authorize('view', $course);

        $progress = $this->completionService->calculateCourseProgress($course, $request->user());

        return response()->json([
            'data' => $progress,
        ]);
    }

    public function teacherStudentsProgress(Request $request, Course $course): JsonResponse
    {
        $this->authorize('viewAnalytics', $course);

        $studentsProgress = $this->completionService->getTeacherStudentsProgress($course);

        return response()->json([
            'data' => $studentsProgress,
        ]);
    }

    public function toggleManual(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:resource,module'],
            'id' => ['required', 'integer'],
        ]);

        $user = $request->user();
        $completable = match ($validated['type']) {
            'resource' => Resource::findOrFail($validated['id']),
            'module' => Module::findOrFail($validated['id']),
        };

        $courseId = match ($validated['type']) {
            'resource' => $completable->module->course_id,
            'module' => $completable->course_id,
        };

        $course = Course::findOrFail($courseId);
        $this->authorize('participateAsStudent', $course);

        $completion = $this->completionService->toggleManualCompletion($user, $completable);

        return response()->json([
            'data' => $completion,
            'message' => 'Completion status updated.',
        ]);
    }

    public function studentGlobalProgress(Request $request): JsonResponse
    {
        $user = $request->user();

        $progress = $this->completionService->calculateStudentGlobalProgress($user);

        return response()->json([
            'success' => true,
            'data' => $progress,
        ]);
    }
}
