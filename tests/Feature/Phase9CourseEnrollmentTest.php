<?php

namespace Tests\Feature;

use App\Enums\CourseEnrollmentMode;
use App\Enums\CourseVisibility;
use App\Models\Course;
use App\Models\CourseEnrollmentCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase9CourseEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        foreach (['admin', 'teacher', 'student'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
    }

    public function test_student_can_join_auto_accept_course()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
            'enrollment_mode' => CourseEnrollmentMode::AUTO_ACCEPT,
            'visibility' => CourseVisibility::PUBLIC,
        ]);

        $response = $this->actingAs($student)->postJson("/api/v1/courses/{$course->id}/join");

        $response->assertStatus(201);
        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
            'status' => 'active',
        ]);
        
        $this->assertNotNull(DB::table('course_user')->where('course_id', $course->id)->where('user_id', $student->id)->first()->enrolled_at);
    }

    public function test_student_joining_approval_required_creates_pending_request()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
            'enrollment_mode' => CourseEnrollmentMode::APPROVAL_REQUIRED,
            'visibility' => CourseVisibility::PUBLIC,
        ]);

        $response = $this->actingAs($student)->postJson("/api/v1/courses/{$course->id}/join");

        $response->assertStatus(201);
        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
            'status' => 'pending',
        ]);
    }

    public function test_student_cannot_join_code_only_course_without_code()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
            'enrollment_mode' => CourseEnrollmentMode::CODE_ONLY,
            'visibility' => CourseVisibility::PUBLIC,
        ]);

        $response = $this->actingAs($student)->postJson("/api/v1/courses/{$course->id}/join");

        $response->assertStatus(403);
        $this->assertDatabaseMissing('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
        ]);
    }

    public function test_joining_twice_does_not_create_duplicate_and_returns_200()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
            'enrollment_mode' => CourseEnrollmentMode::AUTO_ACCEPT,
        ]);

        $course->students()->attach($student->id, ['status' => 'active']);

        $response = $this->actingAs($student)->postJson("/api/v1/courses/{$course->id}/join");

        $response->assertStatus(200);
        $this->assertEquals(1, DB::table('course_user')->where('course_id', $course->id)->where('user_id', $student->id)->count());
    }

    public function test_direct_join_rejects_hidden_draft_and_archived_courses(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $this->actingAs($student);

        foreach ([
            ['visibility' => CourseVisibility::HIDDEN],
            ['status' => 'draft'],
            ['status' => 'archived'],
        ] as $restrictions) {
            $course = Course::factory()->create($restrictions + [
                'teacher_id' => $teacher->id,
                'status' => 'published',
                'visibility' => CourseVisibility::PUBLIC,
                'enrollment_mode' => CourseEnrollmentMode::AUTO_ACCEPT,
            ]);

            $this->postJson("/api/v1/courses/{$course->id}/join")->assertForbidden();
            $this->assertDatabaseMissing('course_user', ['course_id' => $course->id, 'user_id' => $student->id]);
        }
    }

    public function test_hidden_courses_are_not_discoverable_for_students()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $publicCourse = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'visibility' => CourseVisibility::PUBLIC,
        ]);
        $hiddenCourse = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'visibility' => CourseVisibility::HIDDEN,
        ]);

        $response = $this->actingAs($student)->getJson('/api/v1/courses');

        $response->assertStatus(200);
        $response->assertJsonFragment(['id' => $publicCourse->id]);
        $response->assertJsonMissing(['id' => $hiddenCourse->id]);
    }

    public function test_code_enrollment_works_for_code_only_course()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'enrollment_mode' => CourseEnrollmentMode::CODE_ONLY,
        ]);

        $code = CourseEnrollmentCode::create([
            'course_id' => $course->id,
            'code' => 'XYZ123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($student)->postJson("/api/v1/enroll/self", [
            'code' => 'XYZ123',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
            'status' => 'active',
        ]);
    }

    public function test_teacher_can_approve_pending_request()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'enrollment_mode' => CourseEnrollmentMode::APPROVAL_REQUIRED,
        ]);

        $course->students()->attach($student->id, ['status' => 'pending']);

        $response = $this->actingAs($teacher)->postJson("/api/v1/courses/{$course->id}/students/{$student->id}/approve");

        $response->assertStatus(200);
        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
            'status' => 'active',
        ]);
    }

    public function test_suspended_student_joining_does_not_bypass_suspension()
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create()->syncRoles('student');
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'enrollment_mode' => CourseEnrollmentMode::AUTO_ACCEPT,
        ]);

        $course->students()->attach($student->id, ['status' => 'suspended']);

        $response = $this->actingAs($student)->postJson("/api/v1/courses/{$course->id}/join");

        $response->assertStatus(200);
        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
            'status' => 'suspended',
        ]);
    }
}
