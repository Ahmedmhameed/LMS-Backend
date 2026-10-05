<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\Submission;
use App\Models\User;
use App\Services\Assignment\AssignmentDeadlineService;
use App\Services\Gradebook\GradebookService;
use App\Services\Progress\ActivityCompletionService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StudentAnalyticsService
{
    public function __construct(
        protected ActivityCompletionService $completionService,
        protected GradebookService $gradebookService,
        protected AssignmentDeadlineService $deadlineService
    ) {}

    public function dashboard(User $student): array
    {
        $courses = $student->enrolledCourses()->get();
        $courseSummaries = [];

        foreach ($courses as $course) {
            $progress = $this->completionService->calculateCourseProgress($course, $student);
            $gradeInfo = $this->gradebookService->calculateStudentCourseGrade($course, $student);

            $courseSummaries[] = [
                'course_id' => $course->id,
                'course_name' => $course->name,
                'progress_percent' => $progress['progress_percent'],
                'completed_count' => $progress['completed_count'],
                'required_count' => $progress['required_count'],
                'is_completed' => $progress['is_completed'],
                'overall_percent' => $gradeInfo['overall_percent'],
                'letter_grade' => $gradeInfo['letter_grade'],
            ];
        }

        $enrolledCourseIds = $courses->pluck('id')->toArray();

        // Extension-adjusted upcoming assignment & quiz deadlines
        $upcomingDeadlines = $this->getUpcomingDeadlines($student, $enrolledCourseIds);

        // Recent released grades
        $recentGrades = $this->getRecentGrades($student, $enrolledCourseIds);

        // Unread counts
        $unreadNotificationsCount = $student->unreadNotifications()->count();
        $unreadAnnouncementsCount = $this->getUnreadAnnouncementsCount($student, $enrolledCourseIds);
        $unreadMessagesCount = app(\App\Services\Messaging\MessagingService::class)->getUnreadCount($student);

        return [
            'courses' => $courseSummaries,
            'upcoming_deadlines' => $upcomingDeadlines,
            'recent_grades' => $recentGrades,
            'unread_notifications_count' => $unreadNotificationsCount,
            'unread_announcements_count' => $unreadAnnouncementsCount,
            'unread_messages_count' => $unreadMessagesCount,
        ];
    }

    private function getUpcomingDeadlines(User $student, array $courseIds): array
    {
        if (empty($courseIds)) {
            return [];
        }

        $deadlines = [];
        $now = now();
        $limitDate = now()->addDays(30);

        // 1. Assignments
        $assignments = Assignment::whereIn('course_id', $courseIds)
            ->where('status', 'published')
            ->whereNotNull('due_at')
            ->with(['course', 'submissions' => function ($q) use ($student) {
                $q->where('student_id', $student->id);
            }])
            ->get();

        foreach ($assignments as $assignment) {
            $effectiveDue = $this->deadlineService->getEffectiveDueDate($assignment, $student);
            if ($effectiveDue && $effectiveDue->gte($now) && $effectiveDue->lte($limitDate)) {
                $submission = $assignment->submissions->first();

                $statusVal = $submission ? ($submission->status instanceof \BackedEnum ? $submission->status->value : (string) $submission->status) : 'not_started';

                $deadlines[] = [
                    'type' => 'assignment',
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'course_id' => $assignment->course_id,
                    'course_name' => $assignment->course->name,
                    'due_at' => $effectiveDue->toIso8601String(),
                    'is_extended' => $effectiveDue->gt($assignment->due_at),
                    'submission_status' => $statusVal,
                ];
            }
        }

        // 2. Quizzes
        $quizzes = Quiz::whereIn('course_id', $courseIds)
            ->where('status', 'published')
            ->whereNotNull('available_until')
            ->with(['course', 'attempts' => function ($q) use ($student) {
                $q->where('user_id', $student->id)->latest();
            }])
            ->get();

        foreach ($quizzes as $quiz) {
            $until = Carbon::parse($quiz->available_until);
            if ($until->gte($now) && $until->lte($limitDate)) {
                $attempt = $quiz->attempts->first();

                $deadlines[] = [
                    'type' => 'quiz',
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'course_id' => $quiz->course_id,
                    'course_name' => $quiz->course->name,
                    'due_at' => $until->toIso8601String(),
                    'is_extended' => false,
                    'submission_status' => $attempt ? $attempt->status : 'not_started',
                ];
            }
        }

        usort($deadlines, fn ($a, $b) => strcmp($a['due_at'], $b['due_at']));

        return $deadlines;
    }

    private function getRecentGrades(User $student, array $courseIds): array
    {
        if (empty($courseIds)) {
            return [];
        }

        $submissions = Submission::whereIn('assignment_id', function ($q) use ($courseIds) {
            $q->select('id')->from('assignments')->whereIn('course_id', $courseIds);
        })
            ->where('student_id', $student->id)
            ->whereIn('status', ['released', 'graded'])
            ->with(['assignment.course'])
            ->latest('updated_at')
            ->take(5)
            ->get();

        return $submissions->map(function ($sub) {
            return [
                'submission_id' => $sub->id,
                'assignment_id' => $sub->assignment_id,
                'assignment_title' => $sub->assignment->title,
                'course_name' => $sub->assignment->course->name,
                'score' => $sub->total_score,
                'status' => $sub->status instanceof \BackedEnum ? $sub->status->value : (string) $sub->status,
                'updated_at' => $sub->updated_at->toIso8601String(),
            ];
        })->toArray();
    }

    private function getUnreadAnnouncementsCount(User $student, array $courseIds): int
    {
        if (empty($courseIds)) {
            return 0;
        }

        $publishedAnnouncementsCount = Announcement::whereIn('course_id', $courseIds)
            ->where('status', 'published')
            ->count();

        $readCount = AnnouncementRead::where('student_id', $student->id)
            ->whereIn('announcement_id', function ($q) use ($courseIds) {
                $q->select('id')->from('announcements')->whereIn('course_id', $courseIds);
            })
            ->count();

        return max(0, $publishedAnnouncementsCount - $readCount);
    }
}
