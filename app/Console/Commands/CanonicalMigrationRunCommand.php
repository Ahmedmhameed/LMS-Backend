<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CanonicalMigration\CanonicalMigrationService;
use App\Services\CanonicalMigration\MigrationExecutionMode;

class CanonicalMigrationRunCommand extends Command
{
    protected $signature = 'canonical:migrate {--force : Force run without confirmation}';
    protected $description = 'Execute canonical migration in normal mode (PERSISTENT)';

    public function handle(CanonicalMigrationService $migrationService)
    {
        if (!$this->option('force')) {
            if (!$this->confirm('This will modify the canonical database tables. Have you run the preflight and dry-run commands first?')) {
                $this->info('Migration aborted.');
                return Command::SUCCESS;
            }
        }

        $this->info('Starting Migration (PERSISTENT Mode)...');
        
        $this->info('Migrating Assignments...');
        $assignmentResults = $migrationService->migrateAllAssignments(500, MigrationExecutionMode::NORMAL);
        
        if (isset($assignmentResults['status']) && $assignmentResults['status'] === 'locked') {
            $this->error($assignmentResults['message']);
            return Command::FAILURE;
        }

        $this->table(
            ['Population', 'Processed', 'Migrated', 'Quarantined', 'Failed'],
            [[
                'Assignments', 
                $assignmentResults['processed'], 
                $assignmentResults['migrated'], 
                $assignmentResults['quarantined'], 
                $assignmentResults['failed']
            ]]
        );

        $this->info('Migrating Quizzes...');
        $quizResults = $migrationService->migrateAllQuizzes(500, MigrationExecutionMode::NORMAL);
        
        if (isset($quizResults['status']) && $quizResults['status'] === 'locked') {
            $this->error($quizResults['message']);
            return Command::FAILURE;
        }

        $this->table(
            ['Population', 'Processed', 'Migrated', 'Quarantined', 'Failed'],
            [[
                'Quizzes', 
                $quizResults['processed'], 
                $quizResults['migrated'], 
                $quizResults['quarantined'], 
                $quizResults['failed']
            ]]
        );

        $this->info('Migration completed successfully.');
        return Command::SUCCESS;
    }
}
