<?php

namespace App\Services\CanonicalMigration;

use Illuminate\Support\Facades\DB;

class MigrationPreflightService
{
    /**
     * Run full preflight checks and return a structured report.
     */
    public function runChecks(): array
    {
        $report = [
            'ready' => false,
            'checked' => 0,
            'passed' => 0,
            'warnings' => 0,
            'errors' => 0,
            'excluded' => 0,
            'details' => [
                'assignments' => $this->checkAssignments(),
                'quizzes' => $this->checkQuizzes(),
                'submissions' => $this->checkSubmissions(),
                'submission_versions' => $this->checkSubmissionVersions(),
                'quiz_attempts' => $this->checkQuizAttempts(),
                'quiz_attempt_answers' => $this->checkQuizAttemptAnswers(),
                'ai_grading_logs' => $this->checkAIGradingLogs(),
                'topics' => $this->checkTopics(),
                'lessons' => $this->checkLessons(),
                'resources' => $this->checkResources(),
            ],
        ];

        // Aggregate counts
        foreach ($report['details'] as $entity => $stats) {
            $report['checked'] += $stats['total'];
            $report['passed'] += $stats['passed'];
            $report['errors'] += count($stats['errors']);
            $report['warnings'] += count($stats['warnings']);
            $report['excluded'] += count($stats['excluded']);
        }

        $report['ready'] = ($report['errors'] === 0);

        return $report;
    }

    protected function checkAssignments(): array
    {
        $total = DB::table('assignments')->count();
        $errors = [];
        $warnings = [];
        $excluded = [];

        // Check duplicates
        $duplicates = DB::table('assignments')
            ->select('id', DB::raw('count(*) as count'))
            ->groupBy('id')
            ->having('count', '>', 1)
            ->pluck('id');
        
        if ($duplicates->isNotEmpty()) {
            $errors[] = "Duplicate assignment IDs found: " . $duplicates->implode(', ');
        }

        // Domain integrity check: negative max points? (Example check based on domain)
        // If applicable. Assuming assignments are relatively safe.

        return [
            'total' => $total,
            'passed' => $total - count($errors) - count($excluded),
            'errors' => $errors,
            'warnings' => $warnings,
            'excluded' => $excluded,
        ];
    }

    protected function checkQuizzes(): array
    {
        $total = DB::table('quizzes')->count();
        $errors = [];
        $warnings = [];
        $excluded = [];

        // Check duplicates
        $duplicates = DB::table('quizzes')
            ->select('id', DB::raw('count(*) as count'))
            ->groupBy('id')
            ->having('count', '>', 1)
            ->pluck('id');
        
        if ($duplicates->isNotEmpty()) {
            $errors[] = "Duplicate quiz IDs found: " . $duplicates->implode(', ');
        }

        return [
            'total' => $total,
            'passed' => $total - count($errors) - count($excluded),
            'errors' => $errors,
            'warnings' => $warnings,
            'excluded' => $excluded,
        ];
    }

    protected function checkSubmissions(): array
    {
        $total = DB::table('submissions')->count();
        $errors = [];
        $warnings = [];
        $excluded = [];

        // Dependency integrity check
        $orphaned = DB::table('submissions')
            ->leftJoin('assignments', 'submissions.assignment_id', '=', 'assignments.id')
            ->whereNull('assignments.id')
            ->pluck('submissions.id');

        if ($orphaned->isNotEmpty()) {
            $errors[] = "Orphaned submissions without valid assignment: " . $orphaned->count();
        }

        return [
            'total' => $total,
            'passed' => $total - count($errors) - count($excluded),
            'errors' => $errors,
            'warnings' => $warnings,
            'excluded' => $excluded,
        ];
    }

    protected function checkSubmissionVersions(): array
    {
        $total = DB::table('assignment_submission_versions')->count();
        $errors = [];
        $warnings = [];
        $excluded = [];

        // Dependency integrity check
        $orphaned = DB::table('assignment_submission_versions')
            ->leftJoin('submissions', 'assignment_submission_versions.submission_id', '=', 'submissions.id')
            ->whereNull('submissions.id')
            ->pluck('assignment_submission_versions.id');

        if ($orphaned->isNotEmpty()) {
            $errors[] = "Orphaned submission versions without valid submission: " . $orphaned->count();
        }

        // Domain check: negative grades
        $negativeGrades = DB::table('assignment_submission_versions')
            ->whereNotNull('grade')
            ->where('grade', '<', 0)
            ->pluck('id');

        if ($negativeGrades->isNotEmpty()) {
            $errors[] = "Submission versions with negative grades: " . $negativeGrades->count();
        }

        return [
            'total' => $total,
            'passed' => $total - count($errors) - count($excluded),
            'errors' => $errors,
            'warnings' => $warnings,
            'excluded' => $excluded,
        ];
    }

    protected function checkQuizAttempts(): array
    {
        $total = DB::table('quiz_attempts')->count();
        $errors = [];
        $warnings = [];
        $excluded = [];

        // Dependency integrity check
        $orphaned = DB::table('quiz_attempts')
            ->leftJoin('quizzes', 'quiz_attempts.quiz_id', '=', 'quizzes.id')
            ->whereNull('quizzes.id')
            ->pluck('quiz_attempts.id');

        if ($orphaned->isNotEmpty()) {
            $errors[] = "Orphaned quiz attempts without valid quiz: " . $orphaned->count();
        }

        return [
            'total' => $total,
            'passed' => $total - count($errors) - count($excluded),
            'errors' => $errors,
            'warnings' => $warnings,
            'excluded' => $excluded,
        ];
    }

    protected function checkQuizAttemptAnswers(): array
    {
        $total = DB::table('quiz_attempt_answers')->count();
        $errors = [];
        $warnings = [];
        $excluded = [];

        // Dependency integrity check
        $orphaned = DB::table('quiz_attempt_answers')
            ->leftJoin('quiz_attempts', 'quiz_attempt_answers.quiz_attempt_id', '=', 'quiz_attempts.id')
            ->whereNull('quiz_attempts.id')
            ->pluck('quiz_attempt_answers.id');

        if ($orphaned->isNotEmpty()) {
            $errors[] = "Orphaned quiz answers without valid quiz attempt: " . $orphaned->count();
        }

        return [
            'total' => $total,
            'passed' => $total - count($errors) - count($excluded),
            'errors' => $errors,
            'warnings' => $warnings,
            'excluded' => $excluded,
        ];
    }

    protected function checkAIGradingLogs(): array
    {
        $total = DB::table('ai_grading_logs')->count();
        $errors = [];
        $warnings = [];
        $excluded = [];

        // In Phase 8, AIEvaluation binds to Answer. ai_grading_logs maps via answer_id.
        $orphanedAssignment = DB::table('ai_grading_logs')
            ->whereNotNull('answer_id')
            ->leftJoin('answers', 'ai_grading_logs.answer_id', '=', 'answers.id')
            ->whereNull('answers.id')
            ->pluck('ai_grading_logs.id');

        if ($orphanedAssignment->isNotEmpty()) {
            $errors[] = "AI logs orphaned from answers: " . $orphanedAssignment->count();
        }

        return [
            'total' => $total,
            'passed' => $total - count($errors) - count($excluded),
            'errors' => $errors,
            'warnings' => $warnings,
            'excluded' => $excluded,
        ];
    }

    protected function checkTopics(): array
    {
        $total = DB::table('topics')->count();
        return ['total' => $total, 'passed' => $total, 'errors' => [], 'warnings' => [], 'excluded' => []];
    }

    protected function checkLessons(): array
    {
        $total = DB::table('lessons')->count();
        return ['total' => $total, 'passed' => $total, 'errors' => [], 'warnings' => [], 'excluded' => []];
    }

    protected function checkResources(): array
    {
        $total = DB::table('resources')->count();
        return ['total' => $total, 'passed' => $total, 'errors' => [], 'warnings' => [], 'excluded' => []];
    }
}
