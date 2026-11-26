<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Admin\Exports\ActivityLogCsvExport;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function __construct(protected ActivityLogService $activityLogService) {}

    public function index(Request $request)
    {
        $this->authorize('admin');

        $logs = $this->activityLogService->query($request->query());

        $stats = [
            'total' => $logs->total(),
            'ai_overrides' => $this->countByCategory($request, 'AI'),
            'security_alerts' => $this->countByCategory($request, 'SECURITY'),
            'active_admins' => User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
                ->where('last_activity', '>=', time() - (15 * 60))
                ->count(),
        ];

        $detail = null;
        if ($request->query('view')) {
            $detail = Activity::with(['causer', 'subject'])->find($request->query('view'));
        }

        $categories = $this->activityLogService->categories();

        return view('dashboard.admin.activity-log', compact(
            'stats', 'logs', 'categories', 'detail'
        ));
    }

    public function export(Request $request, ActivityLogCsvExport $export): StreamedResponse
    {
        $this->authorize('admin');

        return $export->export($request->query());
    }

    private function countByCategory(Request $request, string $category): int
    {
        [$from, $to] = $this->activityLogService->resolveRange($request->query());

        return Activity::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->where('log_name', $category)
            ->count();
    }
}
