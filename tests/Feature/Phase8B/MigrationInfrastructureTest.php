<?php

namespace Tests\Feature\Phase8B;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Services\CanonicalMigration\MigrationRunService;
use App\Services\CanonicalMigration\MigrationLockService;
use App\Services\CanonicalMigration\MigrationQuarantineService;
use App\Services\CanonicalMigration\AssignmentMigrationHandler;
use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\Answer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MigrationInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_migration_run_starts_and_completes()
    {
        $runService = new MigrationRunService();
        $runId = $runService->startRun('test_migration', 'test_domain');
        
        $this->assertDatabaseHas('migration_runs', [
            'id' => $runId,
            'status' => 'running',
            'name' => 'test_migration',
        ]);
        
        $runService->recordProgress($runId, 10, 8, 1, 1);
        $runService->finishRun($runId, true);
        
        $this->assertDatabaseHas('migration_runs', [
            'id' => $runId,
            'status' => 'completed',
            'records_processed' => 10,
            'records_migrated' => 8,
            'records_quarantined' => 1,
            'records_failed' => 1,
        ]);
        
        $this->assertNotNull(DB::table('migration_runs')->where('id', $runId)->value('completed_at'));
    }

    public function test_lock_prevents_concurrent_runs()
    {
        $lockService = new MigrationLockService();
        
        $lock1 = $lockService->acquireLock('test_migration');
        $this->assertNotNull($lock1);
        
        $lock2 = $lockService->acquireLock('test_migration');
        $this->assertNull($lock2, 'Should not acquire lock if already held');
        
        $lockService->releaseLock($lock1);
        
        $lock3 = $lockService->acquireLock('test_migration');
        $this->assertNotNull($lock3, 'Should acquire lock after release');
    }

    public function test_quarantine_records_failures()
    {
        $runService = new MigrationRunService();
        $runId = $runService->startRun('test_quarantine', 'test_domain');

        $quarantineService = new MigrationQuarantineService();
        
        $quarantineService->quarantine($runId, 'assignment', 42, 'Invalid state', ['data' => 'test']);
        
        $this->assertDatabaseHas('migration_quarantine', [
            'record_type' => 'assignment',
            'legacy_id' => 42,
            'status' => 'pending',
            'reason' => 'Invalid state',
        ]);
        
        // Claim for retry
        $records = $quarantineService->claimForRetry('assignment', 10);
        $this->assertCount(1, $records);
        $this->assertEquals(42, $records[0]->legacy_id);
        
        $this->assertDatabaseHas('migration_quarantine', [
            'legacy_id' => 42,
            'status' => 'retrying',
            'retry_count' => 1,
        ]);
        
        $quarantineService->resolve('assignment', 42);
        
        $this->assertDatabaseHas('migration_quarantine', [
            'legacy_id' => 42,
            'status' => 'resolved',
        ]);
    }
}
