<?php

namespace App\Services\Admin\Exports;

use App\Support\CsvCell;
use App\Services\ActivityLogService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogCsvExport
{
    public function __construct(protected ActivityLogService $activityLogService) {}

    /** @param array<string, mixed> $filters */
    public function export(array $filters): StreamedResponse
    {
        $logs = $this->activityLogService->query($filters, perPage: 100000, includeCredentialEvents: false);

        $fileName = 'activity-log-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Timestamp', 'Actor', 'Action', 'Category', 'Target', 'Properties']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->created_at->format('Y-m-d H:i:s'),
                    CsvCell::safe($log->causer?->name ?? 'System'),
                    CsvCell::safe((string) $log->description),
                    CsvCell::safe((string) $log->log_name),
                    CsvCell::safe($log->subject_id ? class_basename($log->subject_type).' #'.$log->subject_id : ''),
                    CsvCell::safe((string) json_encode($log->properties?->all() ?? [])),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
