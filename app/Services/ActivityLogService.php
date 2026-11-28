<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

class ActivityLogService
{
    public function resolveRange(array $query): array
    {
        $range = $query['range'] ?? '24h';

        if ($range === '7d') {
            return [now()->subDays(7)->startOfDay(), now()->endOfDay()];
        }

        if ($range === '30d') {
            return [now()->subDays(30)->startOfDay(), now()->endOfDay()];
        }

        if ($range === 'custom') {
            $from = isset($query['from']) ? Carbon::parse($query['from'])->startOfDay() : now()->subDays(30)->startOfDay();
            $to = isset($query['to']) ? Carbon::parse($query['to'])->endOfDay() : now()->endOfDay();

            return [$from, $to];
        }

        return [now()->subHours(24), now()->endOfDay()];
    }

    /**
     * Shared query backing both the web activity log and the API endpoint.
     * Supports a category filter plus optional free-text action/actor/target
     * filters, returning a paginated set of real activity_log rows.
     */
    public function query(array $query, int $perPage = 15, bool $includeCredentialEvents = true)
    {
        [$from, $to] = $this->resolveRange($query);

        $category = $query['category'] ?? null;
        $action = $query['action'] ?? null;
        $actor = $query['actor'] ?? null;
        $target = $query['target'] ?? null;

        $logs = Activity::query()
            ->with(['causer', 'subject'])
            ->when(! $includeCredentialEvents, fn ($logs) => $logs->where(
                fn ($events) => $events->whereNull('event')
                    ->orWhereNotIn('event', ['ai_credentials.updated', 'ai_credentials.deleted'])
            ))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->when($category, fn ($q) => $q->where('log_name', $category))
            ->when($action, fn ($q) => $q->where('description', 'LIKE', "%{$action}%"))
            ->when($actor, function ($q) use ($actor) {
                $q->whereHasMorph('causer', User::class, function ($users) use ($actor) {
                    $users->where(function ($matches) use ($actor) {
                        $matches->where('name', 'LIKE', "%{$actor}%")
                            ->orWhere('email', 'LIKE', "%{$actor}%");

                        if (ctype_digit((string) $actor)) {
                            $matches->orWhere($matches->getModel()->getQualifiedKeyName(), $actor);
                        }
                    });
                });
            })
            ->when($target, function ($q) use ($target) {
                $q->where(function ($q) use ($target) {
                    $q->where('subject_type', 'LIKE', "%{$target}%")
                        ->orWhere('subject_id', $target);
                });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return $logs;
    }

    public function categories(): array
    {
        return ['AI', 'USER', 'SECURITY', 'CONTENT'];
    }

    public function log(User $causer, string $event, string $description, mixed $subject = null): void
    {
        activity('CONTENT')
            ->causedBy($causer)
            ->performedOn($subject)
            ->event($event)
            ->log($description);
    }
}
