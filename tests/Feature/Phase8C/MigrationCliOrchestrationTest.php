<?php

namespace Tests\Feature\Phase8C;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MigrationCliOrchestrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_command_executes_successfully()
    {
        $this->artisan('canonical:dry-run')
             ->assertExitCode(0);
    }
    
    public function test_preflight_command_executes_successfully()
    {
        $this->artisan('canonical:preflight')
             ->assertExitCode(0);
    }
    
    public function test_reconcile_command_executes_successfully()
    {
        $this->artisan('canonical:reconcile')
             ->assertExitCode(0);
    }
    
    public function test_status_command_executes_successfully()
    {
        $this->artisan('canonical:migration-status')
             ->assertExitCode(0);
    }
}
