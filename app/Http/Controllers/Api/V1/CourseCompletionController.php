<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseCompletionResource;
use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\User;
use App\Services\Academic\CourseCompletionService;
use Illuminate\Http\Request;

class CourseCompletionController extends Controller
{
    public function __construct(protected CourseCompletionService $completionService) {}

    public function index(Request $request, Course $course)
    {
        $user = $request->user();

        if (! $user->hasRole('admin') && $course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized to view course completions.');
        }

        $completions = CourseCompletion::where('course_id', $course->id)
            ->with(['student', 'certificate'])
            ->latest('completed_at')
            ->get();

        return CourseCompletionResource::collection($completions);
    }

    public function showEligibility(Request $request, Course $course)
    {
        $user = $request->user();
        $targetUserId = $request->query('student_id', $user->id);

        if ($targetUserId != $user->id && ! $user->hasRole('admin') && $course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized to view completion eligibility for this student.');
        }

        $targetUser = User::findOrFail($targetUserId);

        $eligibility = $this->completionService->checkEligibility($course, $targetUser);

        return response()->json($eligibility);
    }

    public function complete(Request $request, Course $course)
    {
        $user = $request->user();
        $targetUserId = $request->input('student_id', $user->id);

        if ($targetUserId != $user->id && ! $user->hasRole('admin') && $course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized to trigger course completion for another student.');
        }

        $targetUser = User::findOrFail($targetUserId);

        $completion = $this->completionService->completeCourse($course, $targetUser);
        $completion->load(['student', 'course', 'certificate']);

        return (new CourseCompletionResource($completion))
            ->response()
            ->setStatusCode(200);
    }

    public function myCompletions(Request $request)
    {
        $user = $request->user();

        $completions = CourseCompletion::where('student_id', $user->id)
            ->with(['course', 'certificate'])
            ->latest('completed_at')
            ->get();

        return CourseCompletionResource::collection($completions);
    }
}
