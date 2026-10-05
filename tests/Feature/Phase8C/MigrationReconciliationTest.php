<?php

namespace Tests\Feature\Phase8C;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Services\CanonicalMigration\MigrationReconciliationService;

class MigrationReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reconciliation_returns_correct_structure()
    {
        $service = new MigrationReconciliationService();
        $result = $service->reconcile();
        
        $this->assertArrayHasKey('assignments', $result);
        $this->assertArrayHasKey('quizzes', $result);
        $this->assertArrayHasKey('ai_grading_logs', $result);
        $this->assertArrayHasKey('content_topics', $result);
        
        $assignmentStats = $result['assignments'];
        $this->assertEquals('Assignment Submission Versions', $assignmentStats['population']);
        $this->assertArrayHasKey('source_total', $assignmentStats);
        $this->assertArrayHasKey('migrated', $assignmentStats);
        $this->assertArrayHasKey('quarantined', $assignmentStats);
        $this->assertArrayHasKey('failed', $assignmentStats);
        $this->assertArrayHasKey('excluded', $assignmentStats);
        $this->assertArrayHasKey('balanced', $assignmentStats);
    }
}
