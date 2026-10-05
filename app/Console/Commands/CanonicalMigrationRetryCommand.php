<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CanonicalMigration\MigrationQuarantineService;
use App\Services\CanonicalMigration\CanonicalMigrationService;
use App\Services\CanonicalMigration\MigrationExecutionMode;

class CanonicalMigrationRetryCommand extends Command
{
    protected $signature = 'canonical:migration-retry {--limit=100}';
    protected $description = 'Retry processing quarantined migration records';

    public function handle(MigrationQuarantineService $quarantineService, CanonicalMigrationService $migrationService)
    {
        $this->info('Starting Migration Retry Process...');
        
        $limit = (int) $this->option('limit');
        $records = $quarantineService->claimForRetry($limit);
        
        if ($records->isEmpty()) {
            $this->info('No pending records in quarantine found to retry.');
            return Command::SUCCESS;
        }

        $this->info("Claimed {$records->count()} records for retry.");
        
        $success = 0;
        $failed = 0;

        foreach ($records as $record) {
            try {
                // In a full implementation, we'd route dynamically based on source_type.
                // For simplicity:
                if ($record->source_type === 'assignment') {
                    $migrationService->migrateAssignment($record->source_id, MigrationExecutionMode::NORMAL);
                } elseif ($record->source_type === 'quiz') {
                    $migrationService->migrateQuiz($record->source_id, MigrationExecutionMode::NORMAL);
                } else {
                    throw new \Exception("Unsupported source type for retry: {$record->source_type}");
                }
                
                $quarantineService->resolve($record->id);
                $success++;
                $this->line("Successfully retried {$record->source_type} {$record->source_id}");
            } catch (\Exception $e) {
                // Mark failed again (claimForRetry already incremented attempts and changed status to processing)
                // We need to put it back to failed.
                $quarantineService->quarantine(
                    $record->migration_run_id,
                    $record->source_type,
                    $record->source_id,
                    $e->getMessage(),
                    [] // We could re-encode payload, but existing is fine
                );
                $failed++;
                $this->error("Failed to retry {$record->source_type} {$record->source_id}: " . $e->getMessage());
            }
        }

        $this->info("Retry process completed. Success: {$success}, Failed: {$failed}");
        return Command::SUCCESS;
    }
}
