<?php

namespace App\Services;

use App\Enums\GradedBy;
use App\Models\Answer;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Single source of truth for the override calculation, used by both the
     * header stat and the per-course breakdown so the formula is never
     * duplicated. An answer is "overridden" when a teacher has taken it over
     * (AnswerOverrideService sets graded_by = Teacher), out of all answers
     * that carry an AI score.
     */
    public function computeOverrideMetrics(Builder $base): array
    {
        $aiGraded = (clone $base)->whereNotNull('ai_score')->count();
        $overridden = (clone $base)
            ->whereNotNull('ai_score')
            ->where('graded_by', GradedBy::Teacher->value)
            ->count();

        return [
            'ai_graded' => $aiGraded,
            'overridden' => $overridden,
            'rate' => $aiGraded > 0 ? round($overridden / $aiGraded * 100, 1) : 0.0,
        ];
    }

    public function resolveRange(array $query): array
    {
        $range = $query['range'] ?? '7';

        if ($range === '30') {
            return [now()->subDays(30)->startOfDay(), now()->endOfDay()];
        }

        if ($range === 'custom') {
            $from = isset($query['from']) ? Carbon::parse($query['from'])->startOfDay() : now()->subDays(30)->startOfDay();
            $to = isset($query['to']) ? Carbon::parse($query['to'])->endOfDay() : now()->endOfDay();

            return [$from, $to];
        }

        return [now()->subDays(7)->startOfDay(), now()->endOfDay()];
    }

    public function logsQuery(?Carbon $from, ?Carbon $to, ?int $courseId): \Illuminate\Database\Query\Builder
    {
        return DB::table('ai_grading_logs')
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->when($courseId, fn ($q) => $q->whereIn('answer_id', function ($sub) use ($courseId) {
                $sub->select('answers.id')
                    ->from('answers')
                    ->join('submissions', 'submissions.id', '=', 'answers.submission_id')
                    ->join('assignments', 'assignments.id', '=', 'submissions.assignment_id')
                    ->where('assignments.course_id', $courseId);
            }));
    }

    public function buildDailyBuckets(?Carbon $from, ?Carbon $to, Collection $callsByDay): array
    {
        $start = $from ? $from->copy()->startOfDay() : now()->subDays(6)->startOfDay();
        $end = $to ? $to->copy()->endOfDay() : now()->endOfDay();
        $buckets = [];

        while ($start <= $end) {
            $key = $start->toDateString();
            $buckets[] = [
                'label' => $start->format('M j'),
                'count' => (int) $callsByDay->get($key, 0),
            ];
            $start->addDay();
        }

        return $buckets;
    }

    /**
     * Build the full analytics payload backing both the web page and the API.
     * Returns a chart-ready structure: header stats, AI metrics, per-course
     * override rates, and a daily time series.
     */
    public function build(array $query): array
    {
        [$from, $to] = $this->resolveRange($query);
        $courseId = isset($query['course']) ? (int) $query['course'] : null;

        $courses = Course::orderBy('name')->get(['id', 'name']);

        $answers = Answer::query()
            ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->where('created_at', '<=', $to))
            ->when($courseId, fn (Builder $q) => $q->whereHas('submission.assignment', fn (Builder $a) => $a->where('course_id', $courseId)));

        $override = $this->computeOverrideMetrics($answers);

        $stats = [
            'users' => User::count(),
            'courses' => Course::count(),
        ];

        $aiMetrics = [
            'ai_graded' => $override['ai_graded'],
            'overridden' => $override['overridden'],
            'override_rate' => $override['rate'],
            'avg_latency' => $this->logsQuery($from, $to, $courseId)->avg('latency_ms'),
        ];

        $courseOverrideRates = Course::query()
            ->when($courseId, fn (Builder $q) => $q->where('id', $courseId))
            ->get()
            ->map(function (Course $course) use ($from, $to) {
                $base = Answer::query()
                    ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from))
                    ->when($to, fn (Builder $q) => $q->where('created_at', '<=', $to))
                    ->whereHas('submission.assignment', fn (Builder $a) => $a->where('course_id', $course->id));

                $metrics = $this->computeOverrideMetrics($base);

                return [
                    'name' => $course->name,
                    'ai_graded' => $metrics['ai_graded'],
                    'rate' => $metrics['rate'],
                ];
            })
            ->sortByDesc('rate')
            ->when(! $courseId, fn ($collection) => $collection->take(5))
            ->values();

        $logs = $this->logsQuery($from, $to, $courseId)->get(['created_at']);
        $callsByDay = $logs->groupBy(fn ($log) => Carbon::parse($log->created_at)->toDateString())
            ->map->count();

        $timeSeries = $this->buildDailyBuckets($from, $to, $callsByDay);

        return [
            'range' => [
                'from' => $from?->toDateString(),
                'to' => $to?->toDateString(),
                'course_id' => $courseId,
            ],
            'stats' => $stats,
            'ai_metrics' => $aiMetrics,
            'course_override_rates' => $courseOverrideRates,
            'time_series' => $timeSeries,
            'courses' => $courses->map(fn (Course $course) => ['id' => $course->id, 'name' => $course->name]),
        ];
    }
}
