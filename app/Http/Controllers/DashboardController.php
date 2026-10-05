<?php

namespace App\Http\Controllers;

use App\Models\AiQuestionDraft;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('teacher')) {
            $courses = $user->courses()
                ->withCount(['students', 'assignments', 'topics'])
                ->latest()
                ->get();

            $courseIds = $courses->pluck('id');

            $pendingDraftsCount = AiQuestionDraft::query()
                ->whereHas('topic', fn ($q) => $q->whereIn('course_id', $courseIds))
                ->where('review_status', 'pending')
                ->count();

            $pendingReviewCount = Submission::query()
                ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
                ->whereIn('status', ['submitted', 'graded'])
                ->count();

            $upcomingDueDates = Assignment::query()
                ->whereIn('course_id', $courseIds)
                ->whereNotNull('due_at')
                ->where('status', '!=', 'draft')
                ->orderBy('due_at')
                ->take(5)
                ->get(['id', 'title', 'due_at', 'course_id']);

            return view('dashboard.teacher.courses', compact(
                'courses',
                'pendingDraftsCount',
                'pendingReviewCount',
                'upcomingDueDates',
            ));
        }

        $enrolledCourses = $user->enrolledCourses()
            ->withCount('assignments')
            ->get();

        $upcomingAssignments = Assignment::query()
            ->published()
            ->whereIn('course_id', $enrolledCourses->pluck('id'))
            ->whereDoesntHave('submissions', fn ($q) => $q
                ->where('student_id', $user->id)
                ->whereIn('status', ['submitted', 'graded', 'released']))
            ->with('course')
            ->orderBy('due_at')
            ->get();

        $releasedSubmissions = $user->submissions()
            ->released()
            ->with(['assignment.course', 'answers.question'])
            ->latest('submitted_at')
            ->take(8)
            ->get();

        return view('dashboard.student.index', compact(
            'enrolledCourses',
            'upcomingAssignments',
            'releasedSubmissions',
        ));
    }
}
