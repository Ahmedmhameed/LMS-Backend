<?php

namespace App\Services\CanonicalMigration;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MigrationRollbackService
{
    /**
     * Tier 2 Rollback: Revert canonical records created by a specific migration run.
     * Note: This depends on the audit trail or tracking the timestamps. 
     * Since we do not have a full granular audit trail per canonical UUID in this phase, 
     * this rollback deletes based on canonical relationships traced back to the migration run's domain.
     * This is a "best effort" deterministic rollback.
     */
    public function rollbackRun(int $runId): array
    {
        $run = DB::table('migration_runs')->where('id', $runId)->first();
        if (!$run) {
            throw new \Exception("Migration run {$runId} not found.");
        }

        if ($run->source_domain === 'assignments') {
            return $this->rollbackAssignments();
        } elseif ($run->source_domain === 'quizzes') {
            return $this->rollbackQuizzes();
        }

        return ['status' => 'unsupported_domain'];
    }

    protected function rollbackAssignments(): array
    {
        // Safe cascading delete:
        // Delete Assessments where assessment_type = 'assignment' AND legacy_assignment_id IS NOT NULL
        $count = DB::table('assessments')
            ->where('assessment_type', 'assignment')
            ->whereNotNull('legacy_assignment_id')
            ->delete();

        return ['status' => 'rolled_back', 'assessments_deleted' => $count];
    }

    protected function rollbackQuizzes(): array
    {
        $count = DB::table('assessments')
            ->where('assessment_type', 'quiz')
            ->whereNotNull('legacy_quiz_id')
            ->delete();

        return ['status' => 'rolled_back', 'assessments_deleted' => $count];
    }
}
