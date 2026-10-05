<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CanonicalMigration\MigrationPreflightService;

class CanonicalMigrationPreflightCommand extends Command
{
    protected $signature = 'canonical:preflight';
    protected $description = 'Execute read-only preflight checks for canonical migration';

    public function handle(MigrationPreflightService $preflightService)
    {
        $this->info('Starting Migration Preflight Checks...');
        $report = $preflightService->runChecks();

        $this->table(
            ['Entity', 'Total Checked', 'Passed', 'Errors', 'Warnings', 'Excluded'],
            collect($report['details'])->map(function ($stats, $entity) {
                return [
                    $entity,
                    $stats['total'],
                    $stats['passed'],
                    count($stats['errors']),
                    count($stats['warnings']),
                    count($stats['excluded'])
                ];
            })->toArray()
        );

        if ($report['errors'] > 0) {
            $this->error("Preflight found {$report['errors']} blocking errors.");
            return Command::FAILURE;
        }

        $this->info('Preflight checks passed successfully.');
        return Command::SUCCESS;
    }
}
