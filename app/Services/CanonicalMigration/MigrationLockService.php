<?php

namespace App\Services\CanonicalMigration;

use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\Lock;

class MigrationLockService
{
    /**
     * Get a distributed lock for a migration run.
     */
    public function acquireLock(string $migrationName, int $seconds = 3600): ?Lock
    {
        $lockName = "migration_lock:{$migrationName}";
        
        $lock = Cache::lock($lockName, $seconds);
        
        if ($lock->get()) {
            return $lock;
        }
        
        return null;
    }
    
    /**
     * Release the lock.
     */
    public function releaseLock(Lock $lock): void
    {
        $lock->release();
    }
}
