<?php

namespace App\Services\Calendar;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseEvent;
use App\Models\Quiz;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CalendarService
{
    public function getEventsForUser(User $user, ?string $from = null, ?string $to = null, ?int $courseId = null, ?int $teacherId = null, ?string $type = null): Collection
    {
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->subDays(7)->startOfDay();
        $toDate = $to ? Carbon::parse($to)->endOfDay() : now()->addDays(30)->endOfDay();

        // Determine accessible course IDs for user
        if ($user->hasRole('admin')) {
            $courseQuery = Course::query();
        } elseif ($user->hasRole('teacher')) {
            $courseQuery = Course::where('teacher_id', $user->id);
        } else {
            $courseQuery = $user->enrolledCourses();
        }

        if ($courseId) {
            $courseQuery->where('courses.id', $courseId);
        }
        if ($teacherId) {
            $courseQuery->where('courses.teacher_id', $teacherId);
        }

        $accessibleCourseIds = $courseQuery->pluck('courses.id')->toArray();
        if (empty($accessibleCourseIds)) {
            return collect();
        }

        $events = collect();

        // 1. Assignment Due Dates
        $assignments = Assignment::whereIn('course_id', $accessibleCourseIds)
            ->whereNotNull('due_at')
            ->where('status', 'published')
            ->with(['course', 'extensions'])
            ->get();

        $deadlineService = app(\App\Services\Assignment\AssignmentDeadlineService::class);

        foreach ($assignments as $a) {
            $effectiveDue = $deadlineService->getEffectiveDueDate($a, $user);
            if ($effectiveDue && $effectiveDue->between($fromDate, $toDate)) {
                $events->push([
                    'id' => "assignment-{$a->id}",
                    'source_type' => 'assignment',
                    'source_id' => $a->id,
                    'course_id' => $a->course_id,
                    'course_name' => $a->course->name,
                    'title' => "Assignment Due: {$a->title}",
                    'description' => $a->description,
                    'event_type' => 'assignment_due',
                    'starts_at' => $effectiveDue->toIso8601String(),
                    'ends_at' => $effectiveDue->toIso8601String(),
                    'url' => "/assignments/{$a->id}",
                ]);
            }
        }

        // 2. Quiz Deadlines / Availability
        $quizzes = Quiz::whereIn('course_id', $accessibleCourseIds)
            ->where('status', 'published')
            ->with('course')
            ->get();

        foreach ($quizzes as $q) {
            if ($q->available_from && Carbon::parse($q->available_from)->between($fromDate, $toDate)) {
                $events->push([
                    'id' => "quiz-start-{$q->id}",
                    'source_type' => 'quiz',
                    'source_id' => $q->id,
                    'course_id' => $q->course_id,
                    'course_name' => $q->course->name,
                    'title' => "Quiz Available: {$q->title}",
                    'description' => $q->description,
                    'event_type' => 'quiz_start',
                    'starts_at' => Carbon::parse($q->available_from)->toIso8601String(),
                    'ends_at' => Carbon::parse($q->available_from)->toIso8601String(),
                    'url' => "/quizzes/{$q->id}/take",
                ]);
            }

            if ($q->available_until && Carbon::parse($q->available_until)->between($fromDate, $toDate)) {
                $events->push([
                    'id' => "quiz-due-{$q->id}",
                    'source_type' => 'quiz',
                    'source_id' => $q->id,
                    'course_id' => $q->course_id,
                    'course_name' => $q->course->name,
                    'title' => "Quiz Deadline: {$q->title}",
                    'description' => $q->description,
                    'event_type' => 'quiz_due',
                    'starts_at' => Carbon::parse($q->available_until)->toIso8601String(),
                    'ends_at' => Carbon::parse($q->available_until)->toIso8601String(),
                    'url' => "/quizzes/{$q->id}/take",
                ]);
            }
        }

        // 3. Announcements
        $announcements = Announcement::whereIn('course_id', $accessibleCourseIds)
            ->where('status', 'published')
            ->whereBetween('published_at', [$fromDate, $toDate])
            ->with('course')
            ->get();

        foreach ($announcements as $an) {
            $events->push([
                'id' => "announcement-{$an->id}",
                'source_type' => 'announcement',
                'source_id' => $an->id,
                'course_id' => $an->course_id,
                'course_name' => $an->course->name,
                'title' => "Announcement: {$an->title}",
                'description' => $an->body,
                'event_type' => 'announcement',
                'starts_at' => $an->published_at?->toIso8601String() ?? $an->created_at->toIso8601String(),
                'ends_at' => $an->published_at?->toIso8601String() ?? $an->created_at->toIso8601String(),
                'url' => "/courses/{$an->course_id}",
            ]);
        }

        // 4. Custom Manual Course Events
        $customEvents = CourseEvent::whereIn('course_id', $accessibleCourseIds)
            ->whereBetween('starts_at', [$fromDate, $toDate])
            ->with('course')
            ->get();

        foreach ($customEvents as $ce) {
            $events->push([
                'id' => "event-{$ce->id}",
                'source_type' => 'course_event',
                'source_id' => $ce->id,
                'course_id' => $ce->course_id,
                'course_name' => $ce->course->name,
                'title' => $ce->title,
                'description' => $ce->description,
                'event_type' => $ce->event_type ?: 'course_event',
                'starts_at' => $ce->starts_at->toIso8601String(),
                'ends_at' => $ce->ends_at?->toIso8601String() ?? $ce->starts_at->toIso8601String(),
                'url' => "/courses/{$ce->course_id}",
            ]);
        }

        if ($type) {
            $events = $events->filter(fn($event) => $event['event_type'] === $type || $event['source_type'] === $type);
        }

        return $events->sortBy('starts_at')->values();
    }
}
