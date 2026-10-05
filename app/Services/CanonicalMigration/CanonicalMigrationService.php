<?php

namespace App\Services\CanonicalMigration;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CanonicalMigrationService
{
    protected QuizMigrationHandler $quizHandler;
    protected AssignmentMigrationHandler $assignmentHandler;
    protected MigrationRunService $runService;
    protected MigrationLockService $lockService;
    protected MigrationQuarantineService $quarantineService;

    public function __construct(
        QuizMigrationHandler $quizHandler,
        AssignmentMigrationHandler $assignmentHandler,
        MigrationRunService $runService,
        MigrationLockService $lockService,
        MigrationQuarantineService $quarantineService
    ) {
        $this->quizHandler = $quizHandler;
        $this->assignmentHandler = $assignmentHandler;
        $this->runService = $runService;
        $this->lockService = $lockService;
        $this->quarantineService = $quarantineService;
    }

    /**
     * Run full assignment migration in bounded batches.
     */
    public function migrateAllAssignments(int $batchSize = 500, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): array
    {
        return $this->runMigrationBatch('assignments', 'assignments', $this->assignmentHandler, $batchSize, $mode);
    }

    /**
     * Run full quiz migration in bounded batches.
     */
    public function migrateAllQuizzes(int $batchSize = 500, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): array
    {
        return $this->runMigrationBatch('quizzes', 'quizzes', $this->quizHandler, $batchSize, $mode);
    }

    protected function runMigrationBatch(string $migrationName, string $table, $handler, int $batchSize, MigrationExecutionMode $mode): array
    {
        $lock = null;
        $runId = 0; // 0 means dry-run / no run ID

        if ($mode === MigrationExecutionMode::NORMAL) {
            $lock = $this->lockService->acquireLock($migrationName);
            if (!$lock) {
                return ['status' => 'locked', 'message' => 'Migration is currently running in another process.'];
            }
            $runId = $this->runService->startRun($migrationName, $table);
        }

        $totalProcessed = 0;
        $totalMigrated = 0;
        $totalQuarantined = 0;
        $totalFailed = 0;

        try {
            DB::table($table)->orderBy('id')->chunk($batchSize, function ($records) use ($runId, $handler, $table, $mode, &$totalProcessed, &$totalMigrated, &$totalQuarantined, &$totalFailed) {
                
                $batchProcessed = 0;
                $batchMigrated = 0;
                $batchQuarantined = 0;
                $batchFailed = 0;

                foreach ($records as $record) {
                    $batchProcessed++;
                    
                    try {
                        if ($mode === MigrationExecutionMode::NORMAL) {
                            DB::transaction(function () use ($handler, $record, $mode) {
                                $handler->migrate($record->id, $mode);
                            });
                        } else {
                            // In dry-run, we skip DB::transaction to avoid taking unnecessary locks,
                            // and the handler itself will not call ->save()
                            $handler->migrate($record->id, $mode);
                        }
                        $batchMigrated++;
                    } catch (\Exception $e) {
                        Log::error("Failed to migrate {$table} {$record->id}", [
                            'error' => $e->getMessage(),
                            'mode' => $mode->value,
                        ]);
                        
                        if ($mode === MigrationExecutionMode::NORMAL) {
                            $this->quarantineService->quarantine(
                                $runId,
                                rtrim($table, 's'),
                                $record->id,
                                $e->getMessage(),
                                (array) $record
                            );
                        }
                        
                        $batchQuarantined++;
                        $batchFailed++;
                    }
                }

                if ($mode === MigrationExecutionMode::NORMAL) {
                    $this->runService->recordProgress($runId, $batchProcessed, $batchMigrated, $batchQuarantined, $batchFailed);
                }
                
                $totalProcessed += $batchProcessed;
                $totalMigrated += $batchMigrated;
                $totalQuarantined += $batchQuarantined;
                $totalFailed += $batchFailed;
            });

            if ($mode === MigrationExecutionMode::NORMAL) {
                $this->runService->finishRun($runId, true);
            }
        } catch (\Exception $e) {
            if ($mode === MigrationExecutionMode::NORMAL) {
                $this->runService->finishRun($runId, false);
            }
            throw $e;
        } finally {
            if ($mode === MigrationExecutionMode::NORMAL && $lock) {
                $this->lockService->releaseLock($lock);
            }
        }

        return [
            'status' => 'completed',
            'run_id' => $runId,
            'processed' => $totalProcessed,
            'migrated' => $totalMigrated,
            'quarantined' => $totalQuarantined,
            'failed' => $totalFailed,
        ];
    }
    
    /**
     * Migrate a single legacy quiz
     */
    public function migrateQuiz(int $legacyQuizId, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): void
    {
        if ($mode === MigrationExecutionMode::NORMAL) {
            DB::transaction(function () use ($legacyQuizId, $mode) {
                try {
                    $this->quizHandler->migrate($legacyQuizId, $mode);
                } catch (\Exception $e) {
                    $this->quarantineService->quarantine(0, 'quiz', $legacyQuizId, $e->getMessage());
                    throw $e;
                }
            });
        } else {
            try {
                $this->quizHandler->migrate($legacyQuizId, $mode);
            } catch (\Exception $e) {
                throw $e;
            }
        }
    }

    /**
     * Migrate a single legacy assignment
     */
    public function migrateAssignment(int $legacyAssignmentId, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): void
    {
        if ($mode === MigrationExecutionMode::NORMAL) {
            DB::transaction(function () use ($legacyAssignmentId, $mode) {
                try {
                    $this->assignmentHandler->migrate($legacyAssignmentId, $mode);
                } catch (\Exception $e) {
                    $this->quarantineService->quarantine(0, 'assignment', $legacyAssignmentId, $e->getMessage());
                    throw $e;
                }
            });
        } else {
            try {
                $this->assignmentHandler->migrate($legacyAssignmentId, $mode);
            } catch (\Exception $e) {
                throw $e;
            }
        }
    }
}

