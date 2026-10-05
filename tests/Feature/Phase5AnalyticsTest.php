<?php

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use App\Services\TeacherAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->teacherA = User::factory()->create();
    $this->teacherA->assignRole('teacher');

    $this->teacherB = User::factory()->create();
    $this->teacherB->assignRole('teacher');

    $this->student1 = User::factory()->create();
    $this->student1->assignRole('student');

    $this->courseA = Course::create([
        'name' => 'Course A',
        'teacher_id' => $this->teacherA->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->courseA->students()->attach($this->student1->id);
});

test('teacher analytics overview computes at risk students with explainable reasons', function () {
    // Student 1 has last activity 10 days ago (inactive >= 7 days)
    $this->student1->update(['last_activity' => now()->subDays(10)->timestamp]);

    // Create 2 assignments (none submitted by student 1 -> 2 missing assignments)
    Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Essay 1',
        'status' => 'published',
    ]);
    Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Essay 2',
        'status' => 'published',
    ]);

    $service = app(TeacherAnalyticsService::class);
    $overview = $service->overview($this->courseA);

    expect($overview['at_risk_students'])->not()->toBeEmpty();
    $atRiskStudent = collect($overview['at_risk_students'])->firstWhere('student_id', $this->student1->id);

    expect($atRiskStudent)->not()->toBeNull();
    expect($atRiskStudent['reasons'])->toContain('No activity for 10 days');
    expect($atRiskStudent['reasons'])->toContain('2 missing assignments');
});

test('course analytics API rejects unauthorized teacher from another course', function () {
    $response = $this->actingAs($this->teacherB)->getJson("/api/v1/courses/{$this->courseA->id}/analytics");
    $response->assertStatus(403);
});

test('authorized teacher can retrieve course analytics', function () {
    $response = $this->actingAs($this->teacherA)->getJson("/api/v1/courses/{$this->courseA->id}/analytics");
    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['course', 'at_risk_students', 'assessment_analytics']]);
});

test('student dashboard API returns student enrolled courses and upcoming deadlines', function () {
    $response = $this->actingAs($this->student1)->getJson('/api/v1/student/dashboard');
    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['courses', 'upcoming_deadlines', 'recent_grades']]);
});

test('at risk detection respects exact boundary thresholds', function () {
    // 6 days inactive -> not at risk for inactivity
    $this->student1->update(['last_activity' => now()->subDays(6)->timestamp]);

    $assignment = Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Single Assignment',
        'status' => 'published',
    ]);

    // Mark completion so course progress is 100%
    app(\App\Services\Progress\ActivityCompletionService::class)->markCompleted($this->student1, $assignment);

    $service = app(TeacherAnalyticsService::class);
    $overview6 = $service->overview($this->courseA);

    // 6 days inactive, 100% progress -> should NOT be at risk
    $atRisk6 = collect($overview6['at_risk_students'])->firstWhere('student_id', $this->student1->id);
    expect($atRisk6)->toBeNull();

    // Change to 7 days inactive -> should become at risk
    $this->student1->update(['last_activity' => now()->subDays(7)->timestamp]);

    $overview7 = $service->overview($this->courseA);
    $atRisk7 = collect($overview7['at_risk_students'])->firstWhere('student_id', $this->student1->id);
    expect($atRisk7)->not()->toBeNull();
});

test('atRiskStudents executes constant bulk queries and avoids N+1 queries', function () {
    // Create an assignment and a module/resource
    Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Test Assignment',
        'status' => 'published',
    ]);
    
    $module = \App\Models\Module::create([
        'course_id' => $this->courseA->id,
        'title' => 'Test Module',
        'is_published' => true,
    ]);
    
    \App\Models\Resource::create([
        'module_id' => $module->id,
        'title' => 'Test Resource',
        'type' => 'file',
        'is_published' => true,
        'is_required' => true,
    ]);

    $service = app(TeacherAnalyticsService::class);

    $runAndCountQueries = function (int $studentCount) use ($service) {
        $existingCount = $this->courseA->students()->count();
        $studentsToAdd = max(0, $studentCount - $existingCount);
        
        if ($studentsToAdd > 0) {
            $students = User::factory()->count($studentsToAdd)->create();
            foreach ($students as $student) {
                $student->assignRole('student');
                $this->courseA->students()->attach($student->id);
            }
        }
        
        \Illuminate\Support\Facades\DB::enableQueryLog();
        \Illuminate\Support\Facades\DB::flushQueryLog();

        $service->atRiskStudents($this->courseA);

        return count(\Illuminate\Support\Facades\DB::getQueryLog());
    };

    // Warm-up cache (if any)
    $service->atRiskStudents($this->courseA);
    
    $queryCount10 = $runAndCountQueries(10);
    $queryCount20 = $runAndCountQueries(20);
    $queryCount50 = $runAndCountQueries(50);

    // Assert queries remain constant regardless of student count scaling
    expect($queryCount10)->toBe($queryCount20)
        ->and($queryCount20)->toBe($queryCount50)
        ->and($queryCount50)->toBeLessThan(15);
});

