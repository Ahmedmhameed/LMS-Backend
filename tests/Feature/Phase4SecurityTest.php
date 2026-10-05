<?php

use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\Group;
use App\Models\Question;
use App\Models\Rubric;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    // Teacher & Student for Course A
    $this->teacherA = User::factory()->create();
    $this->teacherA->assignRole('teacher');

    $this->studentA = User::factory()->create();
    $this->studentA->assignRole('student');

    $this->courseA = Course::create([
        'name' => 'Course A',
        'teacher_id' => $this->teacherA->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->courseA->students()->attach($this->studentA->id);

    // Teacher & Student for Course B
    $this->teacherB = User::factory()->create();
    $this->teacherB->assignRole('teacher');

    $this->studentB = User::factory()->create();
    $this->studentB->assignRole('student');

    $this->courseB = Course::create([
        'name' => 'Course B',
        'teacher_id' => $this->teacherB->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->courseB->students()->attach($this->studentB->id);
});

test('extension endpoint rejects dual targets and neither targets', function () {
    $assignment = Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Extension Assignment',
        'status' => 'published',
    ]);

    $groupA = Group::create(['course_id' => $this->courseA->id, 'name' => 'Group A']);

    // Neither student nor group
    $response1 = $this->actingAs($this->teacherA)->postJson("/api/v1/assignments/{$assignment->id}/extensions", [
        'extended_due_at' => now()->addDays(2)->toIso8601String(),
    ]);
    $response1->assertStatus(422);

    // Both student and group
    $response2 = $this->actingAs($this->teacherA)->postJson("/api/v1/assignments/{$assignment->id}/extensions", [
        'student_id' => $this->studentA->id,
        'group_id' => $groupA->id,
        'extended_due_at' => now()->addDays(2)->toIso8601String(),
    ]);
    $response2->assertStatus(422);
});

test('extension endpoint enforces cross course target isolation', function () {
    $assignmentA = Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Assignment A',
        'status' => 'published',
    ]);

    $groupB = Group::create(['course_id' => $this->courseB->id, 'name' => 'Group B']);

    // Grant extension to Student B (enrolled in Course B, NOT Course A)
    $response1 = $this->actingAs($this->teacherA)->postJson("/api/v1/assignments/{$assignmentA->id}/extensions", [
        'student_id' => $this->studentB->id,
        'extended_due_at' => now()->addDays(2)->toIso8601String(),
    ]);
    $response1->assertStatus(422);

    // Grant extension to Group B (belongs to Course B, NOT Course A)
    $response2 = $this->actingAs($this->teacherA)->postJson("/api/v1/assignments/{$assignmentA->id}/extensions", [
        'group_id' => $groupB->id,
        'extended_due_at' => now()->addDays(2)->toIso8601String(),
    ]);
    $response2->assertStatus(422);
});

test('duplicate extension updates existing record atomically', function () {
    $assignmentA = Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Assignment A',
        'status' => 'published',
    ]);

    $due1 = now()->addDays(2)->startOfSecond();
    $due2 = now()->addDays(4)->startOfSecond();

    $this->actingAs($this->teacherA)->postJson("/api/v1/assignments/{$assignmentA->id}/extensions", [
        'student_id' => $this->studentA->id,
        'extended_due_at' => $due1->toIso8601String(),
    ])->assertStatus(201);

    expect(AssignmentExtension::where('assignment_id', $assignmentA->id)->count())->toBe(1);

    $this->actingAs($this->teacherA)->postJson("/api/v1/assignments/{$assignmentA->id}/extensions", [
        'student_id' => $this->studentA->id,
        'extended_due_at' => $due2->toIso8601String(),
    ])->assertStatus(201);

    expect(AssignmentExtension::where('assignment_id', $assignmentA->id)->count())->toBe(1);
    expect(AssignmentExtension::first()->extended_due_at->toDateTimeString())->toBe($due2->toDateTimeString());
});

test('rubric grading rejects cross course rubric and submission mismatch', function () {
    $rubricA = Rubric::create(['course_id' => $this->courseA->id, 'name' => 'Rubric A']);
    $assignmentB = Assignment::create(['course_id' => $this->courseB->id, 'teacher_id' => $this->teacherB->id, 'title' => 'B']);
    $submissionB = Submission::create(['assignment_id' => $assignmentB->id, 'student_id' => $this->studentB->id, 'status' => 'submitted']);

    // Teacher A attempts to grade Submission B with Rubric A
    $response = $this->actingAs($this->teacherA)->postJson("/api/v1/submissions/{$submissionB->id}/rubric-grade/{$rubricA->id}", [
        'evaluations' => [],
    ]);
    $response->assertStatus(422);

    // Teacher B attempts to grade Submission B with Rubric A (different course)
    $response2 = $this->actingAs($this->teacherB)->postJson("/api/v1/submissions/{$submissionB->id}/rubric-grade/{$rubricA->id}", [
        'evaluations' => [],
    ]);
    $response2->assertStatus(422);
});

test('group service rejects adding student not enrolled in course', function () {
    $groupA = Group::create(['course_id' => $this->courseA->id, 'name' => 'Group A']);
    $groupService = app(\App\Services\Group\GroupService::class);

    // Attempt to add Student B (not enrolled in Course A) to Group A
    expect(fn () => $groupService->addMember($groupA, $this->studentB))
        ->toThrow(\InvalidArgumentException::class, 'Student is not enrolled in this course.');
});

test('question import revalidates inputs and enforces 100 max limit', function () {
    $topicA = Topic::create(['course_id' => $this->courseA->id, 'title' => 'Topic A']);
    $importService = app(\App\Services\Question\QuestionImportExportService::class);

    // Over 100 questions
    $over100Questions = array_fill(0, 101, [
        'status' => 'valid',
        'prompt' => 'Sample prompt',
        'type' => 'mcq',
        'points' => 5,
        'options' => ['A' => '1', 'B' => '2'],
    ]);

    expect(fn () => $importService->importQuestions($topicA, $over100Questions))
        ->toThrow(\InvalidArgumentException::class, 'Question import exceeds maximum limit of 100 questions per batch.');

    // Malformed question payload bypassing preview
    $malformed = [[
        'status' => 'valid',
        'prompt' => '', // empty prompt
        'type' => 'invalid_type',
    ]];

    expect(fn () => $importService->importQuestions($topicA, $malformed))
        ->toThrow(\InvalidArgumentException::class);
});

test('student cannot access another student submission files or versions', function () {
    $assignmentA = Assignment::create([
        'course_id' => $this->courseA->id,
        'teacher_id' => $this->teacherA->id,
        'title' => 'Assignment A',
        'status' => 'published',
    ]);

    $submissionA = Submission::create([
        'assignment_id' => $assignmentA->id,
        'student_id' => $this->studentA->id,
        'status' => 'submitted',
    ]);

    // Student B attempts to access Student A's versions
    $response = $this->actingAs($this->studentB)->getJson("/api/v1/submissions/{$submissionA->id}/versions");
    $response->assertStatus(403);
});
