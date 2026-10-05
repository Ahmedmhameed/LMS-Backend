<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiQuestionDraft;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('admin');

        $stats = [
            'users' => User::count(),
            'courses' => Course::count(),
            'assignments' => Assignment::count(),
            'submissions' => Submission::count(),
            'active_admins' => User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
                ->where('last_activity', '>=', now()->subHours(24)->timestamp)
                ->count(),
            'pending_reviews' => Submission::whereIn('status', ['submitted', 'graded'])->count(),
            'pending_drafts' => AiQuestionDraft::where('review_status', 'pending')->count(),
            'released_grades' => Submission::where('status', 'released')->count(),
        ];

        $recentUsers = User::latest()->take(5)->get();
        $recentCourses = Course::with('teacher')->latest()->take(5)->get();

        $activityTrend = $this->activityTrend();

        return view('dashboard.admin.dashboard', compact('stats', 'recentUsers', 'recentCourses', 'activityTrend'));
    }

    private function activityTrend(): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->startOfDay());

        return $days->map(fn ($day) => [
            'label' => $day->format('M j'),
            'count' => Activity::where('created_at', '>=', $day)
                ->where('created_at', '<', $day->copy()->addDay())
                ->count(),
        ])->all();
    }
}
