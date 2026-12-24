<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase8AcademicLifecycleAndCertificatesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $teacher;
    protected User $student;
    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'teacher']);
        Role::firstOrCreate(['name' => 'student']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->teacher = User::factory()->create();
        $this->teacher->assignRole('teacher');

        $this->student = User::factory()->create();
        $this->student->assignRole('student');

        $this->course = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'status' => 'draft',
            'certificate_enabled' => true,
            'completion_min_progress_percent' => 100.0,
            'completion_min_grade_percent' => 50.0,
        ]);
    }

    public function test_teacher_can_publish_unpublish_and_archive_course(): void
    {
        // Publish
        $response = $this->actingAs($this->teacher)
            ->postJson("/api/v1/courses/{$this->course->id}/publish");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'published');

        $this->assertDatabaseHas('courses', [
            'id' => $this->course->id,
            'status' => 'published',
        ]);

        // Unpublish
        $response = $this->actingAs($this->teacher)
            ->postJson("/api/v1/courses/{$this->course->id}/unpublish");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'draft');

        // Archive
        $response = $this->actingAs($this->teacher)
            ->postJson("/api/v1/courses/{$this->course->id}/archive");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'archived');
    }

    public function test_student_cannot_change_course_lifecycle(): void
    {
        $response = $this->actingAs($this->student)
            ->postJson("/api/v1/courses/{$this->course->id}/publish");

        $response->assertStatus(403);
    }

    public function test_teacher_can_manage_student_enrollment_status(): void
    {
        // Enroll as pending
        $this->actingAs($this->teacher)
            ->postJson("/api/v1/courses/{$this->course->id}/students", [
                'user_id' => $this->student->id,
                'status' => 'pending',
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('course_user', [
            'course_id' => $this->course->id,
            'user_id' => $this->student->id,
            'status' => 'pending',
        ]);

        // Approve
        $this->actingAs($this->teacher)
            ->postJson("/api/v1/courses/{$this->course->id}/students/{$this->student->id}/approve")
            ->assertStatus(200)
            ->assertJsonPath('status', 'active');

        // Suspend
        $this->actingAs($this->teacher)
            ->postJson("/api/v1/courses/{$this->course->id}/students/{$this->student->id}/suspend")
            ->assertStatus(200)
            ->assertJsonPath('status', 'suspended');
    }

    public function test_course_completion_eligibility_and_completion_flow(): void
    {
        // Enroll student
        $this->course->students()->attach($this->student->id, ['status' => 'active']);
        $this->course->update(['completion_min_grade_percent' => null]);


        // Check eligibility when 0 progress
        $response = $this->actingAs($this->student)
            ->getJson("/api/v1/courses/{$this->course->id}/completion/eligibility");

        $response->assertStatus(200)
            ->assertJsonPath('is_eligible', false);

        // Attempt completion when ineligible -> fail 422
        $this->actingAs($this->student)
            ->postJson("/api/v1/courses/{$this->course->id}/completion/complete")
            ->assertStatus(422);

        // Create module & lesson and complete it
        $module = Module::create([
            'course_id' => $this->course->id,
            'title' => 'Module 1',
            'is_visible' => true,
            'status' => 'published',
        ]);
        $lesson = Lesson::create([
            'module_id' => $module->id,
            'title' => 'Lesson 1',
            'is_visible' => true,
            'is_required' => true,
            'status' => 'published',
        ]);

        $this->actingAs($this->student)
            ->postJson("/api/v1/lessons/{$lesson->id}/complete")
            ->assertStatus(200);

        // Re-check eligibility
        $response = $this->actingAs($this->student)
            ->getJson("/api/v1/courses/{$this->course->id}/completion/eligibility");

        $response->assertStatus(200)
            ->assertJsonPath('is_eligible', true);

        // Complete course
        $compResponse = $this->actingAs($this->student)
            ->postJson("/api/v1/courses/{$this->course->id}/completion/complete");

        $compResponse->assertStatus(200)
            ->assertJsonPath('data.student_id', $this->student->id)
            ->assertJsonPath('data.course_id', $this->course->id);

        $this->assertDatabaseHas('course_completions', [
            'course_id' => $this->course->id,
            'student_id' => $this->student->id,
        ]);

        $this->assertDatabaseHas('certificates', [
            'course_id' => $this->course->id,
            'student_id' => $this->student->id,
            'status' => 'active',
        ]);

        // Idempotency check: completing again returns same completion
        $repeatResponse = $this->actingAs($this->student)
            ->postJson("/api/v1/courses/{$this->course->id}/completion/complete");

        $repeatResponse->assertStatus(200)
            ->assertJsonPath('data.id', $compResponse->json('data.id'));
    }

    public function test_public_certificate_verification_and_revocation(): void
    {
        $completion = CourseCompletion::create([
            'student_id' => $this->student->id,
            'course_id' => $this->course->id,
            'completed_at' => now(),
            'final_grade_percent' => 95.0,
            'final_letter_grade' => 'A',
            'requirements_snapshot' => [],
        ]);

        $certificate = Certificate::create([
            'certificate_number' => 'CERT-2026-TEST-9999',
            'student_id' => $this->student->id,
            'course_id' => $this->course->id,
            'completion_id' => $completion->id,
            'student_name_snapshot' => $this->student->name,
            'course_name_snapshot' => $this->course->name,
            'issued_at' => now(),
            'status' => 'active',
        ]);

        // Public verify endpoint (no auth)
        $verifyResponse = $this->getJson("/api/v1/certificates/{$certificate->certificate_number}/verify");

        $verifyResponse->assertStatus(200)
            ->assertJsonPath('is_valid', true)
            ->assertJsonPath('student_name', $this->student->name)
            ->assertJsonPath('course_name', $this->course->name)
            ->assertJsonMissing(['student_id', 'email', 'completion_id'])
            ->assertJsonMissingPath('revocation_reason');

        // Download PDF as student
        $downloadResponse = $this->actingAs($this->student)
            ->get("/api/v1/certificates/{$certificate->id}/download");

        $downloadResponse->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        $revocationResponse = $this->actingAs($this->teacher)
            ->postJson("/api/v1/certificates/{$certificate->id}/revoke", [
                'reason' => 'Academic misconduct',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'revoked');

        $revokedAt = $revocationResponse->json('data.revoked_at');
        $this->assertIsString($revokedAt);

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/v1/certificates/{$certificate->certificate_number}/verify")
            ->assertOk()
            ->assertJsonPath('is_valid', false)
            ->assertJsonPath('status', 'revoked')
            ->assertJsonPath('revoked_at', $revokedAt)
            ->assertJsonMissingPath('revocation_reason');

        $this->actingAs($this->student)
            ->getJson("/api/v1/certificates/{$certificate->id}")
            ->assertOk()
            ->assertJsonPath('data.revocation_reason', 'Academic misconduct');

        // Download fails after revocation
        $this->actingAs($this->student)
            ->get("/api/v1/certificates/{$certificate->id}/download")
            ->assertStatus(403);
    }
}
