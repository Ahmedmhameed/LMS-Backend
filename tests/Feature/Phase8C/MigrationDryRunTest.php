<?php

namespace Tests\Feature\Phase8C;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Services\CanonicalMigration\CanonicalMigrationService;
use App\Services\CanonicalMigration\MigrationExecutionMode;
use Illuminate\Support\Facades\DB;

class MigrationDryRunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Since we don't have the exact migrations loaded in this environment, 
        // we'll rely on the schema being set up by Laravel RefreshDatabase.
    }

    public function test_dry_run_does_not_mutate_state()
    {
        /** @var CanonicalMigrationService $service */
        $service = app(CanonicalMigrationService::class);
        
        $runsBefore = DB::table('migration_runs')->count();
        $quarantineBefore = DB::table('migration_quarantine')->count();

        // Run dry-run
        $result = $service->migrateAllAssignments(10, MigrationExecutionMode::DRY_RUN);
        
        // Ensure no new migration_runs were created
        $runsAfter = DB::table('migration_runs')->count();
        $this->assertEquals($runsBefore, $runsAfter, 'Dry run should not create migration_runs');
        
        // Ensure quarantine is unchanged
        $quarantineAfter = DB::table('migration_quarantine')->count();
        $this->assertEquals($quarantineBefore, $quarantineAfter, 'Dry run should not create quarantine records');

        // Note: Actual assertion of Canonical data not being written would require legacy data to exist.
        // If legacy data existed, we would verify Assessments count remains unchanged.
        $this->assertArrayHasKey('status', $result);
        $this->assertEquals('completed', $result['status']);
        $this->assertEquals(0, $result['run_id']);
    }
}
