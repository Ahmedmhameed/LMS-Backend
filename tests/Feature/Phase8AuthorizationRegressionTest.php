<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Module;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase8AuthorizationRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        foreach (['admin', 'teacher', 'student'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
        
        // Setup a course, a teacher, a student, and a non-enrolled student.
        $this->teacher = User::factory()->create();
        $this->teacher->assignRole('teacher');
        $this->course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
        
        $this->enrolledStudent = User::factory()->create();
        $this->enrolledStudent->assignRole('student');
        $this->course->students()->attach($this->enrolledStudent->id);

        $this->nonEnrolledStudent = User::factory()->create();
        $this->nonEnrolledStudent->assignRole('student');
        
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
        $this->admin->assignRole('student'); // Route middleware requires 'student', policy checks 'admin'
        
        $this->module = Module::create([
            'course_id' => $this->course->id,
            'title' => 'Test Module',
            'status' => 'published',
            'order' => 1,
        ]);
        $this->resource = Resource::create([
            'module_id' => $this->module->id,
            'title' => 'Test Resource',
            'type' => 'link',
            'url' => 'https://example.com',
            'status' => 'published',
            'order' => 1,
        ]);
    }

    public function test_activity_completion_toggle_manual_authorization()
    {
        $payload = [
            'type' => 'resource',
            'id' => $this->resource->id,
        ];

        // 1. Enrolled student -> ALLOW
        $this->actingAs($this->enrolledStudent)
            ->postJson("/api/v1/completions/toggle", $payload)
            ->assertStatus(200);

        // 2. Non-enrolled student -> 403
        $this->actingAs($this->nonEnrolledStudent)
            ->postJson("/api/v1/completions/toggle", $payload)
            ->assertStatus(403);

        // 3. Teacher -> 403 (This guards against the Phase 8 regression)
        $this->actingAs($this->teacher)
            ->postJson("/api/v1/completions/toggle", $payload)
            ->assertStatus(403);

        // 4. Admin -> ALLOW
        $this->actingAs($this->admin)
            ->postJson("/api/v1/completions/toggle", $payload)
            ->assertStatus(200);
    }

    public function test_gradebook_student_view_authorization()
    {
        // 1. Enrolled student -> ALLOW
        $this->actingAs($this->enrolledStudent)
            ->getJson("/api/v1/courses/{$this->course->id}/gradebook/me")
            ->assertStatus(200);

        // 2. Non-enrolled student -> 403
        $this->actingAs($this->nonEnrolledStudent)
            ->getJson("/api/v1/courses/{$this->course->id}/gradebook/me")
            ->assertStatus(403);

        // 3. Teacher -> 403 (This guards against the Phase 8 regression)
        $this->actingAs($this->teacher)
            ->getJson("/api/v1/courses/{$this->course->id}/gradebook/me")
            ->assertStatus(403);

        // 4. Admin -> ALLOW
        $this->actingAs($this->admin)
            ->getJson("/api/v1/courses/{$this->course->id}/gradebook/me")
            ->assertStatus(200);
    }
}
