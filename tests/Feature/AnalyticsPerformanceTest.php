<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\TeacherAnalyticsService;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AnalyticsPerformanceTest extends TestCase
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

    public function test_teacher_analytics_service_calculates_aggregates_efficiently(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $student = User::factory()->create(['last_activity' => now()->timestamp])->syncRoles('student');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $course->students()->attach($student);

        $topic = Topic::factory()->create(['course_id' => $course->id]);
        $question = Question::factory()->create(['topic_id' => $topic->id, 'points' => 10]);

        $assignment = Assignment::factory()->create(['course_id' => $course->id, 'teacher_id' => $teacher->id]);
        $assignment->questions()->attach($question);

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'released',
            'submitted_at' => now(),
        ]);

        Answer::create([
            'submission_id' => $submission->id,
            'question_id' => $question->id,
            'ai_score' => 8,
            'final_score' => 9,
            'graded_by' => 'teacher',
        ]);

        $startMemory = memory_get_usage();
        $service = new TeacherAnalyticsService($teacher);
        $overview = $service->overview($course);

        $memoryUsed = memory_get_usage() - $startMemory;

        $this->assertEquals(9.0, $overview['avg_final_score']);
        $this->assertEquals(1, $overview['active_students']);
        $this->assertLessThan(2 * 1024 * 1024, $memoryUsed); // Memory delta under 2MB
    }

    public function test_admin_analytics_service_executes_queries_without_oom(): void
    {
        $admin = User::factory()->create()->syncRoles('admin');
        $service = new AnalyticsService;

        $payload = $service->build([]);

        $this->assertArrayHasKey('stats', $payload);
        $this->assertArrayHasKey('ai_metrics', $payload);
        $this->assertArrayHasKey('time_series', $payload);
    }
}
