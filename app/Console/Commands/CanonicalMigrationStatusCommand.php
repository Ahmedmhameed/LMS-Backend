<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CanonicalMigrationStatusCommand extends Command
{
    protected $signature = 'canonical:migration-status';
    protected $description = 'Report canonical migration status and quarantine metrics';

    public function handle()
    {
        $this->info('Canonical Migration Status:');
        
        $runs = DB::table('migration_runs')->orderBy('id', 'desc')->limit(5)->get();
        if ($runs->isEmpty()) {
            $this->info('No migration runs found.');
        } else {
            $this->info('Recent Runs:');
            $this->table(
                ['ID', 'Migration', 'Status', 'Processed', 'Migrated', 'Quarantined', 'Failed', 'Ended At'],
                $runs->map(function ($run) {
                    return [
                        $run->id,
                        $run->migration_name,
                        $run->status,
                        $run->records_processed,
                        $run->records_migrated,
                        $run->records_quarantined,
                        $run->records_failed,
                        $run->ended_at ?? 'Running...',
                    ];
                })->toArray()
            );
        }

        $this->info("\nQuarantine Summary:");
        $quarantine = DB::table('migration_quarantine')
            ->select('source_type', 'status', DB::raw('count(*) as total'))
            ->groupBy('source_type', 'status')
            ->get();
            
        if ($quarantine->isEmpty()) {
            $this->info('No records in quarantine.');
        } else {
            $this->table(
                ['Source Type', 'Status', 'Count'],
                $quarantine->map(function ($q) {
                    return [$q->source_type, $q->status, $q->total];
                })->toArray()
            );
        }

        return Command::SUCCESS;
    }
}
