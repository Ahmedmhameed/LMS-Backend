<?php

namespace App\Services\CanonicalMigration;

use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\Answer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuizMigrationHandler
{
    /**
     * Migrate a legacy Quiz to canonical Assessment with all attempts
     * Returns an array of projected models.
     */
    public function migrate(int $legacyQuizId, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): array
    {
        $legacyQuiz = DB::table('quizzes')->where('id', $legacyQuizId)->first();
        if (!$legacyQuiz) {
            throw new \Exception("Legacy quiz {$legacyQuizId} not found");
        }

        // Create or Update Canonical Assessment
        $assessment = Assessment::firstOrNew(['legacy_quiz_id' => $legacyQuiz->id]);
        if (!$assessment->exists) {
            $assessment->id = (string) Str::uuid();
        }
        $assessment->fill([
            'course_id' => $legacyQuiz->course_id,
            'module_id' => $legacyQuiz->module_id ?? null,
            'title' => $legacyQuiz->title,
            'description' => $legacyQuiz->description,
            'assessment_type' => 'quiz',
            'status' => $legacyQuiz->is_published ? 'published' : 'draft', // Migration: Assessment publication
            'due_at' => $legacyQuiz->due_at ?? null,
            'available_from' => $legacyQuiz->available_from ?? null,
            'available_until' => $legacyQuiz->available_until ?? null,
            'duration_minutes' => $legacyQuiz->time_limit_minutes ?? null,
            'max_attempts' => $legacyQuiz->max_attempts ?? null,
            'passing_score_percent' => $legacyQuiz->passing_score_percent ?? null,
            'grading_policy' => $legacyQuiz->grading_policy ?? 'latest', // REPOSITORY-PROVEN
            'allow_late' => $legacyQuiz->allow_late ?? false,
            'is_group_assignment' => false,
            'auto_release' => $legacyQuiz->auto_release_results ?? false,
            'created_at' => $legacyQuiz->created_at,
            'updated_at' => $legacyQuiz->updated_at,
        ]);
        
        if ($mode === MigrationExecutionMode::NORMAL) {
            $assessment->save();
        }

        $attemptsData = $this->migrateAttempts($assessment->id, $legacyQuizId, $mode);
        
        return [
            'assessment' => $assessment,
            'attempts' => $attemptsData['attempts'],
            'answers' => $attemptsData['answers'],
        ];
    }

    protected function migrateAttempts(string $assessmentId, int $legacyQuizId, MigrationExecutionMode $mode): array
    {
        $legacyAttempts = DB::table('quiz_attempts')->where('quiz_id', $legacyQuizId)->get();
        $projectedAttempts = [];
        $projectedAnswers = [];

        foreach ($legacyAttempts as $legacyAttempt) {
            $attempt = Attempt::firstOrNew(['legacy_quiz_attempt_id' => $legacyAttempt->id]);
            if (!$attempt->exists) {
                $attempt->id = (string) Str::uuid();
            }
            $attempt->fill([
                'assessment_id' => $assessmentId,
                'student_id' => $legacyAttempt->user_id,
                'attempt_number' => $legacyAttempt->attempt_number, // REPOSITORY-PROVEN
                'status' => $legacyAttempt->status ?? 'submitted',
                'is_released' => (bool) $legacyAttempt->is_released, // REPOSITORY-PROVEN
                'started_at' => $legacyAttempt->started_at ?? null,
                'submitted_at' => $legacyAttempt->completed_at ?? null,
                'total_score' => $legacyAttempt->score, // REPOSITORY-PROVEN
                'created_at' => $legacyAttempt->created_at,
                'updated_at' => $legacyAttempt->updated_at,
            ]);
            
            if ($mode === MigrationExecutionMode::NORMAL) {
                $attempt->save();
            }
            
            $projectedAttempts[] = $attempt;

            $answers = $this->migrateAnswers($attempt->id, $legacyAttempt->id, $mode);
            $projectedAnswers = array_merge($projectedAnswers, $answers);
        }
        
        return [
            'attempts' => $projectedAttempts,
            'answers' => $projectedAnswers,
        ];
    }

    protected function migrateAnswers(string $attemptId, int $legacyAttemptId, MigrationExecutionMode $mode): array
    {
        $legacyAnswers = DB::table('quiz_attempt_answers')->where('attempt_id', $legacyAttemptId)->get();
        $projectedAnswers = [];

        foreach ($legacyAnswers as $legacyAnswer) {
            $answer = Answer::firstOrNew(['legacy_quiz_attempt_answer_id' => $legacyAnswer->id]);
            if (!$answer->exists) {
                $answer->id = (string) Str::uuid();
            }
            $answer->fill([
                'attempt_id' => $attemptId,
                'question_id' => $legacyAnswer->question_id,
                'answer_text' => $legacyAnswer->answer_text ?? null,
                'selected_option' => $legacyAnswer->selected_option_id ?? null,
                'system_score' => $legacyAnswer->auto_score ?? null,
                'ai_score' => $legacyAnswer->ai_score ?? null,
                'teacher_score' => $legacyAnswer->manual_score ?? null,
                'final_score' => $legacyAnswer->score, // REPOSITORY-PROVEN (Answer.final_score -> Attempt.total_score)
                'graded_by' => $legacyAnswer->graded_by ?? null,
                'status' => 'graded',
                'created_at' => $legacyAnswer->created_at,
                'updated_at' => $legacyAnswer->updated_at,
            ]);
            
            if ($mode === MigrationExecutionMode::NORMAL) {
                $answer->save();
            }
            
            $projectedAnswers[] = $answer;
        }
        
        return $projectedAnswers;
    }
}

