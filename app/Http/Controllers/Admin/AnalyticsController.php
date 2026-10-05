<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __construct(protected AnalyticsService $analyticsService) {}

    public function index(Request $request)
    {
        $this->authorize('admin');

        $payload = $this->analyticsService->build($request->query());

        $courses = collect($payload['courses'])->map(fn (array $c) => (object) $c);
        $courseOverrideRates = collect($payload['course_override_rates'])->map(fn (array $c) => (object) $c);
        $timeSeries = $payload['time_series'];

        $recentAiLogs = $this->logsQuery($request)->orderByDesc('created_at')->limit(10)->get();

        return view('dashboard.admin.analytics', [
            'stats' => $payload['stats'],
            'aiMetrics' => $payload['ai_metrics'],
            'courseOverrideRates' => $courseOverrideRates,
            'recentAiLogs' => $recentAiLogs,
            'timeSeries' => $timeSeries,
            'courses' => $courses,
            'courseId' => $payload['range']['course_id'],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('admin');

        $payload = $this->analyticsService->build($request->query());

        $override = [
            'ai_graded' => $payload['ai_metrics']['ai_graded'],
            'rate' => $payload['ai_metrics']['override_rate'],
        ];
        $timeSeries = $payload['time_series'];
        $courseOverrideRates = $payload['course_override_rates'];

        $fileName = 'analytics-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($override, $timeSeries, $courseOverrideRates, $payload) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Metric', 'Value']);
            fputcsv($handle, ['Range', ($payload['range']['from'] ?? 'all').' to '.($payload['range']['to'] ?? 'now')]);
            fputcsv($handle, ['Course', $payload['range']['course_id'] ?: 'All Courses']);
            fputcsv($handle, ['Total Users (in range)', User::count()]);
            fputcsv($handle, ['Total Courses (in range)', Course::count()]);
            fputcsv($handle, ['AI-Graded Answers', $override['ai_graded']]);
            fputcsv($handle, ['Teacher Override Rate (%)', $override['rate']]);
            fputcsv($handle, []);

            fputcsv($handle, ['AI Calls by Day', 'Count']);
            foreach ($timeSeries as $point) {
                fputcsv($handle, [$point['label'], $point['count']]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['Override Rate by Course', 'AI-Graded', 'Rate %']);
            foreach ($courseOverrideRates as $row) {
                fputcsv($handle, [$row['name'], $row['ai_graded'], $row['rate']]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function logsQuery(Request $request): Builder
    {
        [$from, $to] = $this->analyticsService->resolveRange($request->query());
        $courseId = $request->query('course') ? (int) $request->query('course') : null;

        return $this->analyticsService->logsQuery($from, $to, $courseId);
    }
}
