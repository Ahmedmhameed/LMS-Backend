<?php

namespace App\Services\CanonicalMigration;

use Illuminate\Support\Facades\DB;

class MigrationReconciliationService
{
    /**
     * Run full reconciliation for all migrated entities.
     * Implements SOURCE = MIGRATED + QUARANTINED + FAILED + EXCLUDED
     */
    public function reconcile(): array
    {
        return [
            'assignments' => $this->reconcileAssignments(),
            'quizzes' => $this->reconcileQuizzes(),
            'ai_grading_logs' => $this->reconcileAIGradingLogs(),
            'content_topics' => $this->reconcileTopics(),
            'content_lessons' => $this->reconcileLessons(),
            'content_resources' => $this->reconcileResources(),
        ];
    }

    protected function reconcileAssignments(): array
    {
        // For assignment submission versions
        $sourceTotal = DB::table('assignment_submission_versions')->count();
        $quarantined = DB::table('migration_quarantine')->where('source_type', 'assignment')->count(); // rough proxy
        $failed = 0; // Manual tracking
        $excluded = 0;

        $migratedVersions = DB::table('assignment_submission_versions')
            ->join('attempts', 'assignment_submission_versions.id', '=', 'attempts.legacy_submission_version_id')
            ->select('assignment_submission_versions.*', 'attempts.id as attempt_id', 'attempts.total_score')
            ->get();
            
        $migrated = $migratedVersions->count();

        $balanced = ($sourceTotal === ($migrated + $quarantined + $failed + $excluded));

        $errors = [];
        $warnings = [];

        foreach ($migratedVersions as $version) {
            $legacyGrade = $version->grade ?? null;
            if (!is_null($legacyGrade) && $legacyGrade != $version->total_score) {
                $errors[] = "Score mismatch for legacy version {$version->id}: legacy {$legacyGrade} != attempt {$version->total_score}";
            }
            
            // Check synthetic answer
            $answer = DB::table('answers')
                ->where('attempt_id', $version->attempt_id)
                ->whereNull('question_id')
                ->first();
                
            if (!$answer) {
                $errors[] = "Missing synthetic answer for attempt {$version->attempt_id}";
            } elseif ($answer->final_score != $version->total_score) {
                $errors[] = "Synthetic answer score mismatch for attempt {$version->attempt_id}: answer {$answer->final_score} != attempt {$version->total_score}";
            }
        }

        return [
            'population' => 'Assignment Submission Versions',
            'source_total' => $sourceTotal,
            'migrated' => $migrated,
            'quarantined' => $quarantined,
            'failed' => $failed,
            'excluded' => $excluded,
            'balanced' => $balanced,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    protected function reconcileQuizzes(): array
    {
        // For quiz attempt answers
        $sourceTotal = DB::table('quiz_attempt_answers')->count();
        $quarantined = DB::table('migration_quarantine')->where('source_type', 'quiz')->count(); // rough proxy
        $failed = 0;
        $excluded = 0;

        $migratedAnswers = DB::table('quiz_attempt_answers')
            ->join('answers', 'quiz_attempt_answers.id', '=', 'answers.legacy_quiz_attempt_answer_id')
            ->select('quiz_attempt_answers.*', 'answers.id as answer_id', 'answers.final_score')
            ->get();
            
        $migrated = $migratedAnswers->count();

        $balanced = ($sourceTotal === ($migrated + $quarantined + $failed + $excluded));

        $errors = [];
        $warnings = [];

        foreach ($migratedAnswers as $answer) {
            $legacyScore = $answer->score ?? null;
            if (!is_null($legacyScore) && $legacyScore != $answer->final_score) {
                $errors[] = "Score mismatch for legacy answer {$answer->id}: legacy {$legacyScore} != canonical {$answer->final_score}";
            }
        }

        // Quiz attempts check
        $attemptsTotal = DB::table('quiz_attempts')->count();
        $migratedAttempts = DB::table('quiz_attempts')
            ->join('attempts', 'quiz_attempts.id', '=', 'attempts.legacy_quiz_attempt_id')
            ->select('quiz_attempts.*', 'attempts.id as attempt_id', 'attempts.total_score')
            ->get();
            
        foreach ($migratedAttempts as $attempt) {
            $legacyScore = $attempt->score ?? null;
            if (!is_null($legacyScore) && $legacyScore != $attempt->total_score) {
                $errors[] = "Attempt score mismatch for legacy attempt {$attempt->id}: legacy {$legacyScore} != canonical {$attempt->total_score}";
            }
        }

        return [
            'population' => 'Quiz Attempt Answers',
            'source_total' => $sourceTotal,
            'migrated' => $migrated,
            'quarantined' => $quarantined,
            'failed' => $failed,
            'excluded' => $excluded,
            'balanced' => $balanced,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    protected function reconcileAIGradingLogs(): array
    {
        $sourceTotal = DB::table('ai_grading_logs')->count();
        $quarantined = DB::table('migration_quarantine')->where('source_type', 'ai_grading_logs')->count();
        $failed = 0;
        $excluded = 0;

        $migratedLogs = DB::table('ai_grading_logs')
            ->join('ai_evaluations', 'ai_grading_logs.id', '=', 'ai_evaluations.legacy_ai_grading_log_id')
            ->select('ai_grading_logs.*', 'ai_evaluations.id as evaluation_id', 'ai_evaluations.answer_id')
            ->get();
            
        $migrated = $migratedLogs->count();

        $balanced = ($sourceTotal === ($migrated + $quarantined + $failed + $excluded));

        $errors = [];
        $warnings = [];

        foreach ($migratedLogs as $log) {
            if (empty($log->answer_id)) {
                $errors[] = "Migrated AI Evaluation {$log->evaluation_id} for legacy {$log->id} is missing an answer_id";
            }
        }

        return [
            'population' => 'AI Grading Logs',
            'source_total' => $sourceTotal,
            'migrated' => $migrated,
            'quarantined' => $quarantined,
            'failed' => $failed,
            'excluded' => $excluded,
            'balanced' => $balanced,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    protected function reconcileTopics(): array
    {
        return $this->reconcileContentPopulation('topics', 'legacy_topic_id');
    }

    protected function reconcileLessons(): array
    {
        return $this->reconcileContentPopulation('lessons', 'legacy_lesson_id');
    }

    protected function reconcileResources(): array
    {
        return $this->reconcileContentPopulation('resources', 'legacy_resource_id');
    }

    protected function reconcileContentPopulation(string $table, string $legacyIdColumn): array
    {
        $sourceTotal = DB::table($table)->count();
        $quarantined = DB::table('migration_quarantine')->where('source_type', $table)->count();
        $failed = 0;
        $excluded = 0;

        $migratedItems = DB::table($table)
            ->join('content_items', "{$table}.id", '=', "content_items.{$legacyIdColumn}")
            ->select("{$table}.*", 'content_items.id as content_id')
            ->get();
            
        $migrated = $migratedItems->count();
        $balanced = ($sourceTotal === ($migrated + $quarantined + $failed + $excluded));
        
        $errors = [];
        $invalidContents = DB::table('content_items')
            ->whereNotNull('legacy_topic_id')
            ->whereNotNull('legacy_lesson_id')
            ->orWhere(function($query) {
                $query->whereNotNull('legacy_topic_id')
                      ->whereNotNull('legacy_resource_id');
            })
            ->orWhere(function($query) {
                $query->whereNotNull('legacy_lesson_id')
                      ->whereNotNull('legacy_resource_id');
            })
            ->pluck('id');
            
        if ($invalidContents->isNotEmpty()) {
            $errors[] = "Content items with overlapping legacy references: " . $invalidContents->implode(', ');
        }

        return [
            'population' => "Content: {$table}",
            'source_total' => $sourceTotal,
            'migrated' => $migrated,
            'quarantined' => $quarantined,
            'failed' => $failed,
            'excluded' => $excluded,
            'balanced' => $balanced,
            'errors' => $errors,
            'warnings' => [],
        ];
    }
}

