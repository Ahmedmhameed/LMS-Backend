<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CanonicalMigration\MigrationReconciliationService;

class CanonicalMigrationReconcileCommand extends Command
{
    protected $signature = 'canonical:reconcile';
    protected $description = 'Execute canonical migration reconciliation checks';

    public function handle(MigrationReconciliationService $reconciliationService)
    {
        $this->info('Starting Migration Reconciliation...');
        $report = $reconciliationService->reconcile();

        $rows = [];
        $totalErrors = 0;

        foreach ($report as $stats) {
            $rows[] = [
                $stats['population'],
                $stats['source_total'],
                $stats['migrated'],
                $stats['quarantined'],
                $stats['failed'],
                $stats['excluded'],
                $stats['balanced'] ? '<info>YES</info>' : '<error>NO</error>',
                count($stats['errors'])
            ];
            $totalErrors += count($stats['errors']);
        }

        $this->table(
            ['Population', 'Source Total', 'Migrated', 'Quarantined', 'Failed', 'Excluded', 'Balanced?', 'Errors'],
            $rows
        );

        if ($totalErrors > 0) {
            $this->error("Reconciliation found {$totalErrors} data inconsistencies.");
            foreach ($report as $stats) {
                if (!empty($stats['errors'])) {
                    $this->warn("Errors in {$stats['population']}:");
                    foreach ($stats['errors'] as $error) {
                        $this->line("- $error");
                    }
                }
            }
            return Command::FAILURE;
        }

        $this->info('Reconciliation completed successfully. All populations are balanced.');
        return Command::SUCCESS;
    }
}
