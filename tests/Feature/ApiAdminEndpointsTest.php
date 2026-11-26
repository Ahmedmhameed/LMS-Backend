<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\AnalyticsService;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApiAdminEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->registerPermissions(app(Gate::class));

        foreach (['admin', 'teacher', 'student'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }

        config(['ai.models' => ['gpt-4o' => 'GPT-4o', 'gpt-4o-mini' => 'GPT-4o mini']]);
        config(['ai.defaults' => [
            'primary_model' => 'gpt-4o',
            'fallback_model' => 'gpt-4o-mini',
            'timeout_ms' => 30000,
            'max_retries' => 3,
            'token_limit' => 16000,
            'temperature' => 0.2,
            'grading_mode' => 'review_required',
        ]]);

        // Ensure the analytics/activity services resolve (they touch real tables).
        $this->app->make(AnalyticsService::class);
        $this->app->make(ActivityLogService::class);
    }

    private function admin(): User
    {
        return User::factory()->create()->syncRoles('admin');
    }

    private function teacher(): User
    {
        return User::factory()->create()->syncRoles('teacher');
    }

    public function test_non_admin_is_forbidden_on_every_admin_route(): void
    {
        $teacher = $this->teacher();
        $other = User::factory()->create()->syncRoles('student');
        $target = User::factory()->create()->syncRoles('teacher');

        foreach ([$teacher, $other] as $user) {
            $this->actingAs($user, 'sanctum');

            $this->getJson('/api/v1/admin/users')->assertForbidden();
            $this->getJson('/api/v1/admin/users?search=learner')->assertForbidden();
            $this->getJson("/api/v1/admin/users/{$target->id}")->assertStatus(403);
            $this->putJson("/api/v1/admin/users/{$target->id}", ['name' => 'x', 'email' => 'x@y.z'])->assertStatus(403);
            $this->deleteJson("/api/v1/admin/users/{$target->id}")->assertStatus(403);
            $this->getJson('/api/v1/admin/ai-settings')->assertStatus(403);
            $this->putJson('/api/v1/admin/ai-settings', [])->assertStatus(403);
            $this->getJson('/api/v1/admin/analytics')->assertStatus(403);
            $this->getJson('/api/v1/admin/activity-log')->assertStatus(403);
        }
    }

    public function test_admin_can_search_users_by_name_or_email_without_respecting_case(): void
    {
        $this->actingAs($this->admin(), 'sanctum');
        $match = User::factory()->create(['name' => 'Maya Learner', 'email' => 'unique+school@example.test'])->syncRoles('student');
        User::factory()->unverified()->create(['name' => 'Maya Unverified'])->syncRoles('student');
        User::factory()->create(['name' => 'Maya Teacher'])->syncRoles('teacher');

        foreach (['maya', 'unique+school', 'MAYA', 'UNIQUE+SCHOOL'] as $search) {
            $query = http_build_query(['search' => $search, 'role' => 'student', 'status' => 'verified']);

            $this->getJson('/api/v1/admin/users?'.$query)
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $match->id);
        }

        $this->getJson('/api/v1/admin/users?search=%25')
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_user_search_rejects_terms_over_one_hundred_characters(): void
    {
        $this->actingAs($this->admin(), 'sanctum');

        $this->getJson('/api/v1/admin/users?search='.str_repeat('a', 101))
            ->assertUnprocessable()->assertJsonValidationErrors('search');
    }

    public function test_non_admins_cannot_download_admin_exports(): void
    {
        foreach (['users', 'activity-log', 'analytics'] as $resource) {
            $this->getJson("/api/v1/admin/{$resource}/export")->assertUnauthorized();
        }

        foreach ([$this->teacher(), User::factory()->create()->syncRoles('student')] as $user) {
            $this->actingAs($user, 'sanctum');

            foreach (['users', 'activity-log', 'analytics'] as $resource) {
                $this->getJson("/api/v1/admin/{$resource}/export")->assertForbidden();
            }
        }
    }

    public function test_admin_exports_keep_csv_columns_and_filters(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Included Student', 'created_at' => '2026-01-10'])->syncRoles('student');
        User::factory()->unverified()->create(['name' => 'Excluded Student', 'created_at' => '2026-01-10'])->syncRoles('student');
        User::factory()->create(['name' => 'Excluded Date', 'created_at' => '2026-01-12'])->syncRoles('student');
        User::factory()->create(['name' => 'Excluded Role', 'created_at' => '2026-01-10'])->syncRoles('teacher');
        User::factory()->create(['name' => 'Excluded Search', 'created_at' => '2026-01-10'])->syncRoles('student');
        activity('SECURITY')->log('included login');
        activity('CONTENT')->log('excluded login category');
        activity('SECURITY')->log('excluded action');
        $course = Course::factory()->create();

        $cases = [
            ['users', 'role=student&status=verified&search=included&from=2026-01-10&to=2026-01-10', 'Name,Email,Roles,Status,Joined', ['Included Student']],
            ['activity-log', 'range=7d&category=SECURITY&action=login', 'Timestamp,Actor,Action,Category,Target,Properties', ['included login']],
            ['analytics', "range=custom&from=2026-01-10&to=2026-01-11&course={$course->id}", 'Metric,Value', ['2026-01-10 to 2026-01-11', "Course,{$course->id}\n", '"AI Calls by Day",Count', '"Override Rate by Course",AI-Graded,"Rate %"']],
        ];

        foreach ($cases as [$resource, $query, $header, $included]) {
            $file = $resource.'-'.now()->toDateString().'.csv';
            $csv = $this->actingAs($admin, 'sanctum')
                ->get("/api/v1/admin/{$resource}/export?{$query}")
                ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=utf-8')->assertDownload($file)
                ->streamedContent();

            $this->assertStringStartsWith($header."\n", $csv);
            $this->assertStringNotContainsString('excluded', strtolower($csv));

            foreach ($included as $value) {
                $this->assertStringContainsString($value, $csv);
            }

            $legacyCsv = $this->actingAs($admin, 'web')
                ->get("/admin/{$resource}/export?{$query}")->assertOk()->streamedContent();
            $this->assertSame($legacyCsv, $csv);
        }
    }

    public function test_admin_can_list_users_filtered_by_role_and_status(): void
    {
        $this->teacher();
        User::factory()->create()->syncRoles('student');
        User::factory()->create(['email_verified_at' => null])->syncRoles('student');

        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/users?role=teacher')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'roles', 'status']]])
            ->assertJson(fn ($json) => $json->has('data')->etc());

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/users?status=unverified')
            ->assertStatus(200)
            ->assertJson(fn ($json) => $json->has('data')->etc());
    }

    public function test_admin_can_show_update_and_destroy_user(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create()->syncRoles('teacher');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/users/{$target->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $target->id);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/users/{$target->id}", [
                'name' => 'Renamed Teacher',
                'email' => 'renamed@example.com',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Renamed Teacher');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/users/{$target->id}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_admin_cannot_destroy_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/users/{$admin->id}")
            ->assertStatus(403);
    }

    public function test_admin_can_read_and_update_ai_settings(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/ai-settings')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['primary_model', 'grading_mode'], 'models']);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/admin/ai-settings', [
                'primary_model' => 'gpt-4o',
                'fallback_model' => 'gpt-4o-mini',
                'timeout_ms' => 45000,
                'max_retries' => 2,
                'token_limit' => 32000,
                'temperature' => 0.5,
                'auto_release' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.grading_mode', 'auto_release');

        $this->assertEquals('auto_release', Setting::get('ai.grading_mode'));
    }

    public function test_admin_can_read_analytics(): void
    {
        $admin = $this->admin();
        Course::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/analytics')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['stats', 'ai_metrics', 'course_override_rates', 'time_series'],
            ]);
    }

    public function test_admin_can_read_activity_log_with_category_filter(): void
    {
        $admin = $this->admin();

        activity()->useLog('CONTENT')->log('ai_questions_generated');
        activity()->useLog('SECURITY')->log('role_assigned');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/activity-log')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'description', 'category', 'created_at']]]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/activity-log?category=SECURITY')
            ->assertStatus(200)
            ->assertJson(fn ($json) => $json->has('data', 1)->etc());

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/activity-log?category=AI')
            ->assertStatus(200)
            ->assertJson(fn ($json) => $json->has('data', 0)->etc());
    }
}
