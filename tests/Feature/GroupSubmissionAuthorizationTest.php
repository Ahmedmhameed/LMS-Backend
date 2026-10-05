<?php

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Group;
use App\Models\Submission;
use App\Models\User;
use App\Services\Group\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('teacher');

    $this->student1 = User::factory()->create(['name' => 'Student 1 (Creator)']);
    $this->student1->assignRole('student');

    $this->student2 = User::factory()->create(['name' => 'Student 2 (Current Member)']);
    $this->student2->assignRole('student');

    $this->student3 = User::factory()->create(['name' => 'Student 3 (Former Snapshot Member)']);
    $this->student3->assignRole('student');

    $this->student4 = User::factory()->create(['name' => 'Student 4 (Other Course Student)']);
    $this->student4->assignRole('student');

    $this->unrelatedStudent = User::factory()->create(['name' => 'Student 5 (Unrelated)']);
    $this->unrelatedStudent->assignRole('student');

    $this->course = Course::create([
        'name' => 'CS 201',
        'teacher_id' => $this->teacher->id,
    ]);

    $this->course->students()->attach([
        $this->student1->id,
        $this->student2->id,
        $this->student3->id,
        $this->student4->id,
    ]);

    $this->group = app(GroupService::class)->createGroup($this->course, 'Alpha Team');
    app(GroupService::class)->addMember($this->group, $this->student1);
    app(GroupService::class)->addMember($this->group, $this->student2);
    app(GroupService::class)->addMember($this->group, $this->student3);

    $this->assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Group Project 1',
        'is_group_assignment' => true,
        'status' => 'published',
    ]);

    // Create group submission with snapshot containing student 1, student 2, and student 3
    $this->submission = Submission::create([
        'assignment_id' => $this->assignment->id,
        'student_id' => $this->student1->id,
        'group_id' => $this->group->id,
        'group_members_snapshot' => ['member_ids' => [$this->student1->id, $this->student2->id, $this->student3->id]],
        'status' => SubmissionStatus::Released,
        'submitted_at' => now(),
    ]);

    // Student 3 is removed from the group AFTER submission snapshot was taken
    app(GroupService::class)->removeMember($this->group, $this->student3);
});

test('group submission authorization enforces snapshot access across all 7 user roles', function () {
    // 1. Group Creator (Student 1) -> Allowed
    $res1 = $this->actingAs($this->student1, 'sanctum')->getJson("/api/v1/submissions/{$this->submission->id}/results");
    $res1->assertStatus(200);

    // 2. Current Group Member (Student 2) -> Allowed
    $res2 = $this->actingAs($this->student2, 'sanctum')->getJson("/api/v1/submissions/{$this->submission->id}/results");
    $res2->assertStatus(200);

    // 3. Former Snapshot Member (Student 3 - removed after snapshot) -> Allowed via snapshot
    $res3 = $this->actingAs($this->student3, 'sanctum')->getJson("/api/v1/submissions/{$this->submission->id}/results");
    $res3->assertStatus(200);

    // 4. Non-member Student in Course (Student 4) -> Forbidden 403
    $res4 = $this->actingAs($this->student4, 'sanctum')->getJson("/api/v1/submissions/{$this->submission->id}/results");
    $res4->assertStatus(403);

    // 5. Course Teacher -> Allowed
    $res5 = $this->actingAs($this->teacher, 'sanctum')->getJson("/api/v1/submissions/{$this->submission->id}/results");
    $res5->assertStatus(200);

    // 6. Admin -> Allowed
    $res6 = $this->actingAs($this->admin, 'sanctum')->getJson("/api/v1/submissions/{$this->submission->id}/results");
    $res6->assertStatus(200);

    // 7. Unrelated Student not in course -> Forbidden 403
    $res7 = $this->actingAs($this->unrelatedStudent, 'sanctum')->getJson("/api/v1/submissions/{$this->submission->id}/results");
    $res7->assertStatus(403);
});
