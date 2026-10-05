<?php

use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\Group;
use App\Models\Rubric;
use App\Models\Submission;
use App\Models\User;
use App\Services\Assignment\AssignmentDeadlineService;
use App\Services\Assignment\AssignmentSubmissionService;
use App\Services\Gradebook\GradebookService;
use App\Services\Grading\RubricService;
use App\Services\Group\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('teacher');

    $this->student1 = User::factory()->create();
    $this->student1->assignRole('student');

    $this->student2 = User::factory()->create();
    $this->student2->assignRole('student');

    $this->course = Course::create([
        'name' => 'CS 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach([$this->student1->id, $this->student2->id]);
});

test('group submission snapshot preserves historical grade distribution after roster changes', function () {
    $groupService = app(GroupService::class);
    $submissionService = app(AssignmentSubmissionService::class);
    $gradebookService = app(GradebookService::class);

    // 1. Create group with Student 1 & Student 2
    $group = $groupService->createGroup($this->course, 'Team Matrix');
    $groupService->addMember($group, $this->student1);
    $groupService->addMember($group, $this->student2);

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Group Project',
        'is_group_assignment' => true,
        'status' => 'published',
    ]);

    // 2. Student 1 submits attempt for Group
    $version = $submissionService->submitAttempt($assignment, $this->student1, 'Project Report');
    $submission = $version->submission;

    expect($submission->group_members_snapshot)->not()->toBeNull();
    expect($submission->group_members_snapshot['member_ids'])->toContain($this->student1->id, $this->student2->id);

    // 3. Score submission & sync gradebook
    $submission->update(['total_score' => 95.0, 'status' => 'graded']);
    $gradebookService->syncAssignmentGrade($submission);

    $matrixBefore = $gradebookService->getCourseGradebookMatrix($this->course);
    $student1Grade = $matrixBefore['totals'][$this->student1->id] ?? null;
    $student2Grade = $matrixBefore['totals'][$this->student2->id] ?? null;
    expect($student1Grade['overall_percent'])->toBe(95.0);
    expect($student2Grade['overall_percent'])->toBe(95.0);

    // 4. Student 2 leaves group, Student 3 joins group
    $student3 = User::factory()->create();
    $student3->assignRole('student');
    $this->course->students()->attach($student3->id);

    $groupService->removeMember($group, $this->student2);
    $groupService->addMember($group, $student3);

    // 5. Re-sync gradebook for historical submission
    $gradebookService->syncAssignmentGrade($submission);

    // Historical grade must still belong to Student 1 & Student 2 (snapshot members), NOT Student 3
    $matrixAfter = $gradebookService->getCourseGradebookMatrix($this->course);
    $student2GradeAfter = $matrixAfter['totals'][$this->student2->id] ?? null;
    $student3GradeAfter = $matrixAfter['totals'][$student3->id] ?? null;

    expect($student2GradeAfter['overall_percent'])->toBe(95.0);
    expect($student3GradeAfter['overall_percent'])->toBe(0.0);
});

test('rubric grade snapshot preserves historical criteria weight and scoring immutability', function () {
    $rubricService = app(RubricService::class);

    $rubric = $rubricService->saveRubric($this->course, [
        'name' => 'Coding Rubric',
        'criteria' => [
            [
                'name' => 'Correctness',
                'weight' => 2.0,
                'levels' => [
                    ['name' => 'Pass', 'points' => 10],
                ],
            ],
        ],
    ]);

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Code Lab',
        'rubric_id' => $rubric->id,
        'status' => 'published',
    ]);

    $submission = Submission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $this->student1->id,
        'status' => 'submitted',
    ]);

    $level = $rubric->criteria[0]->levels[0];
    $grade = $rubricService->gradeSubmissionWithRubric(
        $submission,
        $rubric,
        $this->teacher,
        [['criterion_id' => $rubric->criteria[0]->id, 'level_id' => $level->id]]
    );

    expect($grade->total_score)->toBe(20.0); // 10 pts * 2.0 weight
    expect($grade->items[0]->criterion_weight)->toBe(2.0);

    // Modify original rubric criteria weight to 1.0
    $rubricService->saveRubric($this->course, [
        'name' => 'Coding Rubric Modified',
        'criteria' => [
            [
                'name' => 'Correctness Modified',
                'weight' => 1.0,
                'levels' => [
                    ['name' => 'Pass Modified', 'points' => 5],
                ],
            ],
        ],
    ], null, $rubric);

    // Historical grade item snapshot must retain original snapshot weight and scores
    $gradeItem = $grade->items()->first();
    expect($gradeItem->criterion_name)->toBe('Correctness');
    expect($gradeItem->criterion_weight)->toBe(2.0);
    expect($gradeItem->points_awarded)->toBe(20.0);
});

test('submission policy allows submission during valid extension and grace period', function () {
    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Extended Homework',
        'due_at' => now()->subHour(), // Past base due date
        'allow_late' => false,
        'status' => 'published',
    ]);

    $submission = Submission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $this->student1->id,
        'status' => 'in_progress',
    ]);

    // Grant extension
    AssignmentExtension::create([
        'assignment_id' => $assignment->id,
        'student_id' => $this->student1->id,
        'extended_due_at' => now()->addHours(3),
        'created_by' => $this->teacher->id,
    ]);

    $policy = app(\App\Policies\SubmissionPolicy::class);
    $isSubmitAllowed = $policy->submit($this->student1, $submission);

    expect($isSubmitAllowed)->toBeTrue();
});

test('deadline service auto resolves group extension when student is passed', function () {
    $groupService = app(GroupService::class);
    $deadlineService = app(AssignmentDeadlineService::class);

    $group = $groupService->createGroup($this->course, 'Team Beta');
    $groupService->addMember($group, $this->student1);

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Group Assignment',
        'due_at' => now()->addHour(),
        'is_group_assignment' => true,
        'status' => 'published',
    ]);

    $extendedDue = now()->addDays(3);
    AssignmentExtension::create([
        'assignment_id' => $assignment->id,
        'group_id' => $group->id,
        'extended_due_at' => $extendedDue,
        'created_by' => $this->teacher->id,
    ]);

    // Call getEffectiveDueDate with student1 ONLY (group param is null)
    $effectiveDue = $deadlineService->getEffectiveDueDate($assignment, $this->student1, null);

    expect($effectiveDue->toDateTimeString())->toBe($extendedDue->toDateTimeString());
});
