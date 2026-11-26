<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Services\ActivityLogService;
use App\Services\Admin\Exports\ActivityLogCsvExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function __construct(protected ActivityLogService $activityLogService) {}

    public function index(Request $request)
    {
        $this->authorize('admin');

        $logs = $this->activityLogService->query($request->query());

        return ActivityLogResource::collection($logs);
    }

    public function export(Request $request, ActivityLogCsvExport $export): StreamedResponse
    {
        $this->authorize('admin');

        return $export->export($request->query());
    }
}
