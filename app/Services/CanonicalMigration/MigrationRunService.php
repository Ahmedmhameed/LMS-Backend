<?php

namespace App\Services\CanonicalMigration;

use Illuminate\Support\Facades\DB;

class MigrationRunService
{
    /**
     * Initialize a new migration run or return an existing running one.
     */
    public function startRun(string $name, string $sourceDomain): int
    {
        $run = DB::table('migration_runs')->where('name', $name)->first();
        
        if ($run) {
            if ($run->status === 'failed') {
                DB::table('migration_runs')->where('id', $run->id)->update([
                    'status' => 'running',
                    'updated_at' => now(),
                ]);
            }
            return $run->id;
        }

        return DB::table('migration_runs')->insertGetId([
            'name' => $name,
            'source_domain' => $sourceDomain,
            'status' => 'running',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Record progress for a batch.
     */
    public function recordProgress(int $runId, int $processed, int $migrated, int $quarantined, int $failed): void
    {
        // Using direct increment to avoid race conditions on the tracking counters
        DB::table('migration_runs')->where('id', $runId)->update([
            'records_processed' => DB::raw("records_processed + {$processed}"),
            'records_migrated' => DB::raw("records_migrated + {$migrated}"),
            'records_quarantined' => DB::raw("records_quarantined + {$quarantined}"),
            'records_failed' => DB::raw("records_failed + {$failed}"),
            'updated_at' => now(),
        ]);
    }

    /**
     * Mark the run as completed or failed.
     */
    public function finishRun(int $runId, bool $success = true): void
    {
        DB::table('migration_runs')->where('id', $runId)->update([
            'status' => $success ? 'completed' : 'failed',
            'completed_at' => $success ? now() : null,
            'updated_at' => now(),
        ]);
    }
}
