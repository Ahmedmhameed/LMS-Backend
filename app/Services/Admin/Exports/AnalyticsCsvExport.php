<?php

namespace App\Services\Admin\Exports;

use App\Support\CsvCell;
use App\Models\Course;
use App\Models\User;
use App\Services\AnalyticsService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsCsvExport
{
    public function __construct(protected AnalyticsService $analyticsService) {}

    /** @param array<string, mixed> $filters */
    public function export(array $filters): StreamedResponse
    {
        $payload = $this->analyticsService->build($filters);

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
            fputcsv($handle, ['Total Users', User::count()]);
            fputcsv($handle, ['Total Courses', Course::count()]);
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
                fputcsv($handle, [CsvCell::safe($row['name']), $row['ai_graded'], $row['rate']]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
