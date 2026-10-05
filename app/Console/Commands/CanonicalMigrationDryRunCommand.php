<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CanonicalMigration\CanonicalMigrationService;
use App\Services\CanonicalMigration\MigrationExecutionMode;

class CanonicalMigrationDryRunCommand extends Command
{
    protected $signature = 'canonical:dry-run';
    protected $description = 'Execute canonical migration in dry-run mode (zero mutation)';

    public function handle(CanonicalMigrationService $migrationService)
    {
        $this->info('Starting Migration Dry-Run (Zero Mutation Mode)...');
        
        // Execute Assignments
        $this->info('Projecting Assignments...');
        $assignmentResults = $migrationService->migrateAllAssignments(500, MigrationExecutionMode::DRY_RUN);
        $this->table(
            ['Population', 'Processed', 'Would Migrate', 'Would Quarantine/Fail'],
            [[
                'Assignments', 
                $assignmentResults['processed'], 
                $assignmentResults['migrated'], 
                $assignmentResults['failed']
            ]]
        );

        // Execute Quizzes
        $this->info('Projecting Quizzes...');
        $quizResults = $migrationService->migrateAllQuizzes(500, MigrationExecutionMode::DRY_RUN);
        $this->table(
            ['Population', 'Processed', 'Would Migrate', 'Would Quarantine/Fail'],
            [[
                'Quizzes', 
                $quizResults['processed'], 
                $quizResults['migrated'], 
                $quizResults['failed']
            ]]
        );

        $this->info('Dry-run completed successfully.');
        return Command::SUCCESS;
    }
}
