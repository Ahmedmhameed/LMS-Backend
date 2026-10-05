<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseAnalyticsResource;
use App\Models\Course;
use App\Services\StudentAnalyticsService;
use App\Services\TeacherAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(
        protected TeacherAnalyticsService $teacherAnalyticsService,
        protected StudentAnalyticsService $studentAnalyticsService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            $courses = Course::withCount('students', 'assignments', 'submissions')->get();
        } else {
            $courses = $user->courses()->withCount('students', 'assignments', 'submissions')->get();
        }

        return CourseAnalyticsResource::collection($courses);
    }

    public function courseAnalytics(Request $request, Course $course): JsonResponse
    {
        $this->authorize('viewAnalytics', $course);

        $analytics = $this->teacherAnalyticsService->overview($course);

        return response()->json([
            'success' => true,
            'data' => $analytics,
        ]);
    }

    public function studentDashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $dashboardData = $this->studentAnalyticsService->dashboard($user);

        return response()->json([
            'success' => true,
            'data' => $dashboardData,
        ]);
    }
}
