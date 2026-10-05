<?php

namespace Tests\Feature\Phase8B;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Attempt;
use App\Models\Answer;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class MigrationIdentityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = \App\Models\User::create([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'role' => 'student',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->course = Course::create([
            'id' => 1,
            'name' => 'Test Course',
            'teacher_id' => 1,
            'status' => 'published',
            'start_date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_duplicate_canonical_identity_rejected_by_database()
    {
        // Test A
        Assessment::create([
            'id' => (string) Str::uuid(),
            'legacy_assignment_id' => 42,
            'course_id' => 1,
            'title' => 'First Canonical',
            'assessment_type' => 'assignment',
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/UNIQUE constraint failed/');

        // Force a raw insert to prove the DB rejects it (bypassing firstOrNew)
        DB::table('assessments')->insert([
            'id' => (string) Str::uuid(),
            'legacy_assignment_id' => 42,
            'course_id' => 1,
            'title' => 'Duplicate Canonical',
            'assessment_type' => 'assignment',
            'status' => 'draft',
            'grading_policy' => 'latest'
        ]);
    }

    public function test_nullable_identities_remain_valid()
    {
        // Test B
        Assessment::create([
            'id' => (string) Str::uuid(),
            'legacy_assignment_id' => null,
            'course_id' => 1,
            'title' => 'Manual 1',
            'assessment_type' => 'assignment',
        ]);

        Assessment::create([
            'id' => (string) Str::uuid(),
            'legacy_assignment_id' => null,
            'course_id' => 1,
            'title' => 'Manual 2',
            'assessment_type' => 'assignment',
        ]);

        $this->assertDatabaseCount('assessments', 2);
    }

    public function test_distinct_legacy_identities_remain_valid()
    {
        // Test C
        Assessment::create([
            'id' => (string) Str::uuid(),
            'legacy_assignment_id' => 10,
            'course_id' => 1,
            'title' => 'Source 10',
            'assessment_type' => 'assignment',
        ]);

        Assessment::create([
            'id' => (string) Str::uuid(),
            'legacy_assignment_id' => 20,
            'course_id' => 1,
            'title' => 'Source 20',
            'assessment_type' => 'assignment',
        ]);

        $this->assertDatabaseCount('assessments', 2);
    }

    public function test_migration_remains_idempotent()
    {
        // Test D
        // Setup legacy data
        try {
            DB::statement('ALTER TABLE assignments ADD COLUMN is_published BOOLEAN DEFAULT 0');
            DB::statement('ALTER TABLE submissions ADD COLUMN user_id INTEGER');
            DB::statement('ALTER TABLE submissions ADD COLUMN group_id INTEGER');
        } catch (\Exception $e) {}

        DB::table('assignments')->insert([
            'id' => 99,
            'course_id' => 1,
            'teacher_id' => 1,
            'title' => 'Legacy Assig',
            'is_published' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        $handler = new \App\Services\CanonicalMigration\AssignmentMigrationHandler();
        
        $handler->migrate(99);
        $this->assertDatabaseCount('assessments', 1);
        
        // Running it twice
        $handler->migrate(99);
        $this->assertDatabaseCount('assessments', 1);
    }

    public function test_concurrent_synthetic_answer_identity_protection()
    {
        // Test E (partial unique index test)
        try {
            DB::statement('ALTER TABLE assignments ADD COLUMN is_published BOOLEAN DEFAULT 0');
            DB::statement('ALTER TABLE submissions ADD COLUMN user_id INTEGER');
            DB::statement('ALTER TABLE submissions ADD COLUMN group_id INTEGER');
        } catch (\Exception $e) {}

        DB::table('assignments')->insert([
            'id' => 1,
            'course_id' => 1,
            'teacher_id' => 1,
            'title' => 'Assig E',
            'is_published' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        DB::table('submissions')->insert([
            'id' => 1,
            'assignment_id' => 1,
            'student_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessment = Assessment::create([
            'id' => (string) Str::uuid(),
            'course_id' => 1,
            'title' => 'Synthetic Test Assig',
            'assessment_type' => 'assignment',
        ]);
        
        $attempt = Attempt::create([
            'id' => (string) Str::uuid(),
            'assessment_id' => $assessment->id,
            'student_id' => 1,
            'attempt_number' => 1,
        ]);
        
        // Insert first synthetic answer
        Answer::create([
            'attempt_id' => $attempt->id,
            'question_id' => null,
            'submission_id' => 1,
            'status' => 'draft',
        ]);
        
        // Inserting a second synthetic answer should fail at DB level
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/UNIQUE constraint failed/');
        
        Answer::create([
            'attempt_id' => $attempt->id,
            'question_id' => null,
            'submission_id' => 1,
            'status' => 'draft',
        ]);
    }
}
