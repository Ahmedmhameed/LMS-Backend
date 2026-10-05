<?php

namespace Tests\Feature\Phase8C;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Services\CanonicalMigration\MigrationPreflightService;

class MigrationPreflightTest extends TestCase
{
    use RefreshDatabase;

    public function test_preflight_returns_correct_structure()
    {
        $service = new MigrationPreflightService();
        $report = $service->runChecks();
        
        $this->assertArrayHasKey('ready', $report);
        $this->assertArrayHasKey('checked', $report);
        $this->assertArrayHasKey('passed', $report);
        $this->assertArrayHasKey('warnings', $report);
        $this->assertArrayHasKey('errors', $report);
        $this->assertArrayHasKey('excluded', $report);
        $this->assertArrayHasKey('details', $report);
        
        $this->assertArrayHasKey('assignments', $report['details']);
        $this->assertArrayHasKey('submission_versions', $report['details']);
    }
}
