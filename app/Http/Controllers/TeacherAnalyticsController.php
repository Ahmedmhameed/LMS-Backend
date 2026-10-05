<?php

namespace App\Http\Controllers;

use App\Services\TeacherAnalyticsService;
use Illuminate\Http\Request;

class TeacherAnalyticsController extends Controller
{
    public function __construct(protected TeacherAnalyticsService $analytics) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $courses = $this->analytics->allCourses();

        $courseId = $request->query('course_id', $courses->first()?->id);
        $course = $courses->firstWhere('id', $courseId) ?? $courses->first();

        $data = $course ? $this->analytics->overview($course) : [
            'course' => null,
            'avg_final_score' => 0,
            'ai_discrepancy' => 0,
            'active_students' => 0,
            'submission_rate' => 0,
            'weekly_trends' => collect(),
            'rubric_hotspots' => collect(),
            'student_matrix' => collect(),
        ];

        return view('dashboard.teacher.analytics', array_merge([
            'courses' => $courses,
            'analytics' => $data,
        ]));
    }
}
