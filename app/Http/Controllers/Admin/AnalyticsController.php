<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Exports\AnalyticsCsvExport;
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

    public function export(Request $request, AnalyticsCsvExport $export): StreamedResponse
    {
        $this->authorize('admin');

        return $export->export($request->query());
    }

    private function logsQuery(Request $request): Builder
    {
        [$from, $to] = $this->analyticsService->resolveRange($request->query());
        $courseId = $request->query('course') ? (int) $request->query('course') : null;

        return $this->analyticsService->logsQuery($from, $to, $courseId);
    }
}
