<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->registerPermissions(app(Gate::class));

        foreach (['admin', 'teacher', 'student'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
    }

    public function test_admin_is_redirected_to_analytics_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->syncRoles('admin');

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertRedirect('/admin/dashboard');
    }

    public function test_teacher_sees_their_courses_on_dashboard(): void
    {
        $teacher = User::factory()->create();
        $teacher->syncRoles('teacher');

        $response = $this->actingAs($teacher)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.teacher.courses');
    }

    public function test_student_sees_student_dashboard(): void
    {
        $student = User::factory()->create();
        $student->syncRoles('student');

        $response = $this->actingAs($student)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.student.index');
    }
}
