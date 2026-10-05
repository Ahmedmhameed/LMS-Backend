<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OverviewController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('admin');

        $totalUsers = User::count();
        $totalCourses = Course::count();
        
        $pendingSubmissions = Submission::where('status', 'submitted')
            ->orWhere('status', 'processing')
            ->count();

        $needsAttention = Submission::with(['student', 'assignment.course'])
            ->where('status', 'submitted')
            ->orWhere('status', 'processing')
            ->latest()
            ->take(5)
            ->get();

        $aiUsage = DB::table('ai_grading_logs')
            ->where('created_at', '>=', now()->subHours(24))
            ->count();
            
        $recentFailures = DB::table('ai_grading_logs')
            ->where('created_at', '>=', now()->subHours(24))
            ->whereNull('raw_response')
            ->count();

        $successRate = $aiUsage > 0 
            ? round((($aiUsage - $recentFailures) / $aiUsage) * 100, 1) 
            : 100;

        return response()->json([
            'data' => [
                'kpis' => [
                    'users' => $totalUsers,
                    'courses' => $totalCourses,
                    'pending_submissions' => $pendingSubmissions,
                    'ai_usage_24h' => $aiUsage,
                    'success_rate' => $successRate,
                ],
                'needs_attention' => $needsAttention,
            ]
        ]);
    }
}
