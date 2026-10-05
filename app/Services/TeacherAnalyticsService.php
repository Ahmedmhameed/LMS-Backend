<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TeacherAnalyticsService
{
    public function __construct(protected ?User $teacher = null)
    {
        $this->teacher ??= auth()->user();
    }

    public function allCourses(): Collection
    {
        return $this->teacher->courses()
            ->withCount(['students', 'assignments', 'submissions'])
            ->latest()
            ->get();
    }

    public function overview(Course $course): array
    {
        $avgFinalScore = (float) ($this->courseAnswers($course)->avg('final_score') ?? 0);
        $avgFinalScore = round($avgFinalScore, 1);

        $aiGradedCount = $this->courseAnswers($course)->where('graded_by', 'ai')->count();
        $overriddenCount = $this->courseAnswers($course)
            ->where('graded_by', 'teacher')
            ->whereNotNull('ai_score')
            ->whereNotNull('final_score')
            ->whereColumn('ai_score', '!=', 'final_score')
            ->count();

        $aiDiscrepancy = $aiGradedCount > 0 ? round(($overriddenCount / $aiGradedCount) * 100, 1) : 0;

        $activeStudents = $this->activeStudentsCount($course);
        $submissionRate = $this->submissionRate($course);

        $weeklyTrends = $this->weeklyTrends($course);
        $rubricHotspots = $this->rubricHotspots($course);
        $studentMatrix = $this->studentMatrix($course);
        $atRiskStudents = $this->atRiskStudents($course);
        $assessmentAnalytics = $this->assessmentAnalytics($course);
        $discussionAnalytics = $this->discussionAnalytics($course);

        return [
            'course' => $course,
            'avg_final_score' => $avgFinalScore,
            'ai_discrepancy' => $aiDiscrepancy,
            'active_students' => $activeStudents,
            'submission_rate' => $submissionRate,
            'weekly_trends' => $weeklyTrends,
            'rubric_hotspots' => $rubricHotspots,
            'student_matrix' => $studentMatrix,
            'at_risk_students' => $atRiskStudents,
            'assessment_analytics' => $assessmentAnalytics,
            'discussion_analytics' => $discussionAnalytics,
        ];
    }

    public function atRiskStudents(Course $course): array
    {
        $students = $course->students()->get();
        $assignments = $course->assignments()->where('status', 'published')->get();
        $assignmentIds = $assignments->pluck('id')->toArray();
        $studentIds = $students->pluck('id')->toArray();
        $gradebookService = app(\App\Services\Gradebook\GradebookService::class);

        $atRisk = [];

        // 1. Bulk Progress calculations
        $modules = $course->modules()->visible()->published()->get();
        $moduleIds = $modules->pluck('id');
        $requiredResourcesCount = \App\Models\Resource::whereIn('module_id', $moduleIds)->visible()->published()->where('is_required', true)->count();
        $requiredLessonsCount = \App\Models\Lesson::whereIn('module_id', $moduleIds)->visible()->published()->where('is_required', true)->count();
        $assignmentsCount = $assignments->count();
        $quizzesCount = $course->quizzes()->where('status', 'published')->count();
        $totalRequired = $requiredResourcesCount + $requiredLessonsCount + $assignmentsCount + $quizzesCount;

        $completionsByStudent = \App\Models\ActivityCompletion::where('course_id', $course->id)
            ->whereIn('student_id', $studentIds)
            ->where('status', 'completed')
            ->selectRaw('student_id, count(*) as count')
            ->groupBy('student_id')
            ->pluck('count', 'student_id');

        // 2. Bulk Missing assignments calculations
        $submissionsByStudent = collect();
        if (! empty($assignmentIds)) {
            $submissionsByStudent = \App\Models\Submission::whereIn('assignment_id', $assignmentIds)
                ->whereIn('student_id', $studentIds)
                ->whereIn('status', ['submitted', 'graded', 'released'])
                ->selectRaw('student_id, count(*) as count')
                ->groupBy('student_id')
                ->pluck('count', 'student_id');
        }

        // 3. Bulk Grades calculations
        $gradeMatrix = $gradebookService->getCourseGradebookMatrix($course);
        $totalsDict = $gradeMatrix['totals'];
        $hasGradeItems = count($gradeMatrix['grade_items']) > 0;

        foreach ($students as $student) {
            $reasons = [];

            // 1. Inactivity check (7 days)
            $lastActivity = $student->last_activity;
            $daysInactive = $lastActivity ? (int) floor((now()->timestamp - $lastActivity) / 86400) : 99;
            if ($daysInactive >= 7) {
                $reasons[] = "No activity for {$daysInactive} days";
            }

            // 2. Course progress check (< 40%)
            $completedCount = $completionsByStudent->get($student->id, 0);
            $progressPercent = $totalRequired > 0 ? round(min(100.0, ($completedCount / $totalRequired) * 100), 1) : 0.0;
            
            if ($progressPercent < 40.0 && $totalRequired > 0) {
                $reasons[] = "Course progress is {$progressPercent}% (target >= 40%)";
            }

            // 3. Missing assignments check (>= 2)
            if (! empty($assignmentIds)) {
                $submittedCount = $submissionsByStudent->get($student->id, 0);
                $missingCount = max(0, count($assignmentIds) - $submittedCount);
                if ($missingCount >= 2) {
                    $reasons[] = "{$missingCount} missing assignments";
                }
            }

            // 4. Low average score check (< 50%)
            $studentTotals = $totalsDict[$student->id] ?? null;
            $overallPercent = $studentTotals ? $studentTotals['overall_percent'] : 0.0;
            
            if ($hasGradeItems && $overallPercent < 50.0) {
                $reasons[] = "Average grade is {$overallPercent}% (target >= 50%)";
            }

            if (! empty($reasons)) {
                $riskLevel = count($reasons) >= 3 ? 'high' : 'medium';
                $atRisk[] = [
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_email' => $student->email,
                    'risk_level' => $riskLevel,
                    'reasons' => $reasons,
                    'progress_percent' => $progressPercent,
                    'overall_percent' => $overallPercent,
                    'days_inactive' => $daysInactive,
                ];
            }
        }

        return $atRisk;
    }

    public function assessmentAnalytics(Course $course): array
    {
        $totalStudents = $course->students()->count();
        $assignments = $course->assignments()
            ->where('status', 'published')
            ->with(['submissions' => function ($q) {
                $q->whereIn('status', ['submitted', 'graded', 'released']);
            }])
            ->get();
        $quizzes = $course->quizzes()
            ->where('status', 'published')
            ->with(['attempts' => function ($q) {
                $q->whereIn('status', ['completed', 'graded', 'released']);
            }])
            ->get();

        $assignmentStats = [];
        foreach ($assignments as $a) {
            $submissions = $a->submissions;

            $scores = $submissions->pluck('total_score')->filter(fn ($v) => $v !== null && $v > 0);
            $subCount = $submissions->count();

            $lateCount = 0;
            if ($a->due_at) {
                $lateCount = $submissions->filter(fn ($s) => $s->submitted_at && $s->submitted_at->gt($a->due_at))->count();
            }

            $assignmentStats[] = [
                'id' => $a->id,
                'title' => $a->title,
                'type' => 'assignment',
                'submission_count' => $subCount,
                'completion_rate' => $totalStudents > 0 ? round(($subCount / $totalStudents) * 100, 1) : 0.0,
                'avg_score' => $scores->count() > 0 ? round((float) $scores->avg(), 1) : 0.0,
                'min_score' => $scores->count() > 0 ? round((float) $scores->min(), 1) : 0.0,
                'max_score' => $scores->count() > 0 ? round((float) $scores->max(), 1) : 0.0,
                'late_count' => $lateCount,
            ];
        }

        $quizStats = [];
        foreach ($quizzes as $q) {
            $attempts = $q->attempts;
            $scores = $attempts->pluck('total_score')->filter(fn ($v) => $v !== null);
            $attemptCount = $attempts->count();

            $quizStats[] = [
                'id' => $q->id,
                'title' => $q->title,
                'type' => 'quiz',
                'submission_count' => $attemptCount,
                'completion_rate' => $totalStudents > 0 ? round(($attemptCount / $totalStudents) * 100, 1) : 0.0,
                'avg_score' => $scores->count() > 0 ? round((float) $scores->avg(), 1) : 0.0,
                'min_score' => $scores->count() > 0 ? round((float) $scores->min(), 1) : 0.0,
                'max_score' => $scores->count() > 0 ? round((float) $scores->max(), 1) : 0.0,
                'late_count' => 0,
            ];
        }

        return [
            'assignments' => $assignmentStats,
            'quizzes' => $quizStats,
        ];
    }

    private function courseSubmissions(Course $course): Builder
    {
        return Submission::query()
            ->whereIn('assignment_id', function ($query) use ($course) {
                $query->select('id')->from('assignments')->where('course_id', $course->id);
            });
    }

    private function courseAnswers(Course $course): Builder
    {
        return Answer::query()
            ->whereIn('submission_id', function ($query) use ($course) {
                $query->select('id')->from('submissions')
                    ->whereIn('assignment_id', function ($sub) use ($course) {
                        $sub->select('id')->from('assignments')->where('course_id', $course->id);
                    });
            });
    }

    private function activeStudentsCount(Course $course): int
    {
        return (int) $course->students()
            ->where('last_activity', '>=', now()->subDays(7)->timestamp)
            ->count();
    }

    private function submissionRate(Course $course): float
    {
        $totalStudents = $course->students()->count();
        $totalAssignments = $course->assignments()->count();

        if ($totalStudents === 0 || $totalAssignments === 0) {
            return 0.0;
        }

        $expectedSubmissions = $totalStudents * $totalAssignments;
        $actualSubmissions = $this->courseSubmissions($course)->count();

        return round(($actualSubmissions / $expectedSubmissions) * 100, 1);
    }

    private function weeklyTrends(Course $course): Collection
    {
        $rows = Answer::query()
            ->join('submissions', 'submissions.id', '=', 'answers.submission_id')
            ->join('assignments', 'assignments.id', '=', 'submissions.assignment_id')
            ->join('questions', 'questions.id', '=', 'answers.question_id')
            ->where('assignments.course_id', $course->id)
            ->whereNotNull('submissions.submitted_at')
            ->selectRaw('submissions.id as sub_id, submissions.submitted_at, SUM(answers.final_score) as total_score, SUM(questions.points) as total_points')
            ->groupBy('submissions.id', 'submissions.submitted_at')
            ->get();

        $byWeek = $rows->groupBy(fn ($row) => Carbon::parse($row->submitted_at)->format('Y-\W\W'))
            ->map(function ($group) {
                $total = 0;
                $count = 0;
                foreach ($group as $sub) {
                    if ($sub->total_points > 0) {
                        $total += ($sub->total_score / $sub->total_points) * 100;
                        $count++;
                    }
                }

                return $count > 0 ? round($total / $count, 1) : 0;
            });

        $weeks = [];
        for ($i = 6; $i >= 0; $i--) {
            $weekStart = now()->subWeeks($i)->startOfWeek();
            $weekKey = $weekStart->format('Y-\W\W');
            $label = 'Week '.($i === 0 ? 'Current' : (7 - $i));
            $weeks[] = [
                'label' => $label,
                'value' => $byWeek->get($weekKey, 0),
            ];
        }

        return collect($weeks);
    }

    private function rubricHotspots(Course $course): Collection
    {
        $rows = Answer::query()
            ->join('submissions', 'submissions.id', '=', 'answers.submission_id')
            ->join('assignments', 'assignments.id', '=', 'submissions.assignment_id')
            ->where('assignments.course_id', $course->id)
            ->where('answers.graded_by', 'teacher')
            ->whereNotNull('answers.ai_score')
            ->whereNotNull('answers.final_score')
            ->selectRaw('answers.question_id, AVG(answers.ai_score) as avg_ai, AVG(answers.final_score) as avg_final, COUNT(answers.id) as answer_count')
            ->groupBy('answers.question_id')
            ->get();

        $questions = Question::whereIn('id', $rows->pluck('question_id'))->get()->keyBy('id');

        return $rows->map(function ($row) use ($questions) {
            $avgAi = (float) $row->avg_ai;
            $avgFinal = (float) $row->avg_final;

            return [
                'question_id' => $row->question_id,
                'question' => $questions->get($row->question_id),
                'avg_ai' => round($avgAi, 1),
                'avg_final' => round($avgFinal, 1),
                'delta' => round(abs($avgAi - $avgFinal), 1),
                'count' => (int) $row->answer_count,
            ];
        })
            ->sortByDesc('delta')
            ->take(5)
            ->values();
    }

    private function studentMatrix(Course $course): Collection
    {
        $students = $course->students()->get();

        $rows = Answer::query()
            ->join('submissions', 'submissions.id', '=', 'answers.submission_id')
            ->join('assignments', 'assignments.id', '=', 'submissions.assignment_id')
            ->where('assignments.course_id', $course->id)
            ->selectRaw('submissions.student_id, submissions.status as sub_status, answers.graded_by, answers.ai_score, answers.final_score')
            ->get()
            ->groupBy('student_id');

        return $students->map(function ($student) use ($rows) {
            $studentAnswers = $rows->get($student->id, collect());
            $released = $studentAnswers->where('sub_status', 'released');

            $aiScores = $released->where('graded_by', 'ai')->pluck('ai_score')->filter(fn ($v) => $v !== null);
            $finalScores = $released->pluck('final_score')->filter(fn ($v) => $v !== null);

            $avgAi = $aiScores->count() > 0 ? round($aiScores->avg(), 1) : null;
            $avgFinal = $finalScores->count() > 0 ? round($finalScores->avg(), 1) : null;
            $discrepancy = ($avgAi !== null && $avgFinal !== null) ? round(abs($avgAi - $avgFinal), 1) : null;

            $status = match (true) {
                $released->count() > 0 => 'Reviewed',
                $studentAnswers->count() > 0 => 'Draft',
                default => 'Pending',
            };

            return [
                'student' => $student,
                'ai_score' => $avgAi,
                'final_score' => $avgFinal,
                'discrepancy' => $discrepancy,
                'status' => $status,
            ];
        })->sortByDesc('discrepancy')->values();
    }

    public function discussionAnalytics(Course $course): array
    {
        $forumIds = \App\Models\Forum::where('course_id', $course->id)->pluck('id');
        $threads = \App\Models\ForumThread::whereIn('forum_id', $forumIds)->get();
        $threadIds = $threads->pluck('id');
        $posts = \App\Models\ForumPost::whereIn('thread_id', $threadIds)->get();

        $students = $course->students()->get();

        $studentParticipation = $students->map(function ($student) use ($threads, $posts) {
            $studentThreadsCount = $threads->where('author_id', $student->id)->count();
            $studentPostsCount = $posts->where('author_id', $student->id)->count();
            $totalEngagements = $studentThreadsCount + $studentPostsCount;

            $lastThreadDate = $threads->where('author_id', $student->id)->max('created_at');
            $lastPostDate = $posts->where('author_id', $student->id)->max('created_at');
            $lastActive = max($lastThreadDate, $lastPostDate);

            return [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'student_email' => $student->email,
                'threads_count' => $studentThreadsCount,
                'posts_count' => $studentPostsCount,
                'total_engagements' => $totalEngagements,
                'last_active_at' => $lastActive ? \Carbon\Carbon::parse($lastActive)->toIso8601String() : null,
            ];
        });

        $activeParticipantsCount = $studentParticipation->filter(fn ($s) => $s['total_engagements'] > 0)->count();
        $unengagedStudents = $studentParticipation->filter(fn ($s) => $s['total_engagements'] === 0)->values();

        return [
            'total_threads_count' => $threads->count(),
            'total_replies_count' => $posts->count(),
            'active_participants_count' => $activeParticipantsCount,
            'unengaged_students_count' => $unengagedStudents->count(),
            'unengaged_students' => $unengagedStudents,
            'student_participation' => $studentParticipation->values(),
        ];
    }
}

