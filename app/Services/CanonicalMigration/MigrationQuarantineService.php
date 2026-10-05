<?php

namespace App\Services\CanonicalMigration;

use Illuminate\Support\Facades\DB;

class MigrationQuarantineService
{
    /**
     * Quarantine a failed record.
     */
    public function quarantine(int $runId, string $recordType, int $legacyId, string $reason, array $payload = []): void
    {
        DB::table('migration_quarantine')->upsert([
            [
                'migration_run_id' => $runId,
                'record_type' => $recordType,
                'legacy_id' => $legacyId,
                'reason' => $reason,
                'payload' => json_encode($payload),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ], ['record_type', 'legacy_id'], ['migration_run_id', 'reason', 'payload', 'status', 'updated_at']);
    }

    /**
     * Mark a quarantined record as resolved.
     */
    public function resolve(string $recordType, int $legacyId): void
    {
        DB::table('migration_quarantine')
            ->where('record_type', $recordType)
            ->where('legacy_id', $legacyId)
            ->update([
                'status' => 'resolved',
                'updated_at' => now(),
            ]);
    }

    /**
     * Claim records for retry.
     * Implements atomic update to prevent concurrent workers from claiming the same retry.
     */
    public function claimForRetry(string $recordType, int $limit = 100): array
    {
        // We find pending records and atomically set them to retrying and increment retry_count
        // SQLite doesn't support UPDATE...RETURNING natively in all Laravel versions, so we do it in a transaction
        
        return DB::transaction(function () use ($recordType, $limit) {
            $records = DB::table('migration_quarantine')
                ->where('record_type', $recordType)
                ->whereIn('status', ['pending', 'retrying']) // Could be stuck retrying
                ->limit($limit)
                ->lockForUpdate() // PESSIMISTIC LOCK
                ->get();
                
            if ($records->isEmpty()) {
                return [];
            }
            
            $ids = $records->pluck('id')->toArray();
            
            DB::table('migration_quarantine')
                ->whereIn('id', $ids)
                ->update([
                    'status' => 'retrying',
                    'retry_count' => DB::raw('retry_count + 1'),
                    'updated_at' => now(),
                ]);
                
            return $records->toArray();
        });
    }
}
