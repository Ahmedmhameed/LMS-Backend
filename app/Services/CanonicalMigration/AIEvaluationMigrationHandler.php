<?php

namespace App\Services\CanonicalMigration;

use App\Models\AIEvaluation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AIEvaluationMigrationHandler
{
    /**
     * Migrate legacy AI Grading Logs to canonical AIEvaluations.
     * Returns an array of projected models.
     */
    public function migrateLog(int $legacyLogId, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): array
    {
        $log = DB::table('ai_grading_logs')->where('id', $legacyLogId)->first();
        if (!$log) {
            throw new \Exception("Legacy AI grading log {$legacyLogId} not found");
        }

        // We need an answer_id. The legacy logs point to submissions and questions, or perhaps quiz_attempt_answers.
        // We'll need to resolve the canonical Answer UUID.
        
        // 1. Check if it's an assignment submission log
        $answerId = null;
        if (!empty($log->submission_id) && !empty($log->question_id)) {
            // Find the legacy assignment answer ID in the answers table
            $answer = DB::table('answers')
                ->where('submission_id', $log->submission_id)
                ->where('question_id', $log->question_id)
                ->first();
            if ($answer) {
                $answerId = $answer->id;
            }
        }
        
        if (!$answerId) {
            throw new \Exception("Cannot resolve canonical answer for AI log {$legacyLogId}");
        }

        $evaluation = AIEvaluation::firstOrNew(['legacy_grading_log_id' => $log->id]);
        if (!$evaluation->exists) {
            $evaluation->id = (string) Str::uuid();
        }
        $evaluation->fill([
            'answer_id' => $answerId,
            'score' => $log->score ?? null,
            'feedback' => $log->feedback ?? '',
            'confidence' => $log->confidence ?? null,
            'model' => $log->model_used ?? 'unknown',
            'status' => $log->status ?? 'completed',
            'tokens_used' => $log->tokens_used ?? null,
            'created_at' => $log->created_at,
            'updated_at' => $log->updated_at,
        ]);
        
        if ($mode === MigrationExecutionMode::NORMAL) {
            $evaluation->save();
        }
        
        return [
            'ai_evaluation' => $evaluation,
        ];
    }
}

