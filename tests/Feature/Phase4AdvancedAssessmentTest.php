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
use App\Services\Assignment\AssignmentDeadlineService;
use App\Services\Assignment\AssignmentSubmissionService;
use App\Services\Enrollment\BulkEnrollmentService;
use App\Services\Grading\RubricService;
use App\Services\Group\GroupService;
use App\Services\Question\QuestionImportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('teacher');

    $this->student = User::factory()->create();
    $this->student->assignRole('student');

    $this->course = Course::create([
        'name' => 'Advanced CS 301',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach($this->student->id);
});

test('teacher can create groups and assign students to groups', function () {
    $groupService = app(GroupService::class);

    $group = $groupService->createGroup($this->course, 'Team Alpha', 'Project Group 1');
    expect($group->name)->toBe('Team Alpha');

    $groupService->addMember($group, $this->student);
    expect($group->members()->count())->toBe(1);

    // Adding to second group in same course should fail
    $group2 = $groupService->createGroup($this->course, 'Team Beta');
    expect(fn () => $groupService->addMember($group2, $this->student))
        ->toThrow(\InvalidArgumentException::class);
});

test('assignment deadline service resolves extensions correctly', function () {
    $deadlineService = app(AssignmentDeadlineService::class);

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Term Paper',
        'due_at' => now()->addHours(2),
        'status' => 'published',
    ]);

    $effectiveBefore = $deadlineService->getEffectiveDueDate($assignment, $this->student);
    expect($effectiveBefore->toDateTimeString())->toBe($assignment->due_at->toDateTimeString());

    // Grant extension
    $extendedDue = now()->addDays(2);
    AssignmentExtension::create([
        'assignment_id' => $assignment->id,
        'student_id' => $this->student->id,
        'extended_due_at' => $extendedDue,
        'created_by' => $this->teacher->id,
    ]);

    $effectiveAfter = $deadlineService->getEffectiveDueDate($assignment, $this->student);
    expect($effectiveAfter->toDateTimeString())->toBe($extendedDue->toDateTimeString());
});

test('submission service handles attempt versioning, files, and late penalties', function () {
    Storage::fake('local');
    $submissionService = app(AssignmentSubmissionService::class);

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Lab Assignment 1',
        'due_at' => now()->subHour(), // 1 hour late
        'allow_late' => true,
        'grace_period_minutes' => 15,
        'late_penalty_type' => 'fixed_points_per_period',
        'late_penalty_value' => 5.0,
        'penalty_period_minutes' => 60,
        'max_attempts' => 2,
        'allow_resubmission' => true,
        'status' => 'published',
    ]);

    $file = UploadedFile::fake()->create('report.pdf', 500, 'application/pdf');

    $version1 = $submissionService->submitAttempt(
        $assignment,
        $this->student,
        'Here is my submission text',
        [$file]
    );

    expect($version1->version_number)->toBe(1);
    expect($version1->is_late)->toBeTrue();
    expect($version1->applied_penalty_points)->toBe(5.0);
    expect($version1->files->count())->toBe(1);

    // Second attempt
    $version2 = $submissionService->submitAttempt(
        $assignment,
        $this->student,
        'Updated attempt text'
    );

    expect($version2->version_number)->toBe(2);

    // Third attempt should fail exceeding max_attempts = 2
    expect(fn () => $submissionService->submitAttempt($assignment, $this->student, '3rd text'))
        ->toThrow(\InvalidArgumentException::class);
});

test('rubric service creates rubrics and grades submissions with frozen snapshots', function () {
    $rubricService = app(RubricService::class);

    $rubric = $rubricService->saveRubric($this->course, [
        'name' => 'Essay Rubric',
        'criteria' => [
            [
                'name' => 'Clarity',
                'weight' => 1.0,
                'levels' => [
                    ['name' => 'Poor', 'points' => 2],
                    ['name' => 'Excellent', 'points' => 10],
                ],
            ],
            [
                'name' => 'Structure',
                'weight' => 1.0,
                'levels' => [
                    ['name' => 'Good', 'points' => 8],
                ],
            ],
        ],
    ]);

    expect($rubric->criteria->count())->toBe(2);

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Essay Assignment',
        'rubric_id' => $rubric->id,
        'status' => 'published',
    ]);

    $submission = Submission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $this->student->id,
        'status' => 'submitted',
    ]);

    $clarityLevel = $rubric->criteria[0]->levels[1]; // Excellent (10 pts)
    $structureLevel = $rubric->criteria[1]->levels[0]; // Good (8 pts)

    $rubricGrade = $rubricService->gradeSubmissionWithRubric(
        $submission,
        $rubric,
        $this->teacher,
        [
            ['criterion_id' => $rubric->criteria[0]->id, 'level_id' => $clarityLevel->id, 'feedback' => 'Great clarity!'],
            ['criterion_id' => $rubric->criteria[1]->id, 'level_id' => $structureLevel->id, 'feedback' => 'Well structured.'],
        ]
    );

    expect($rubricGrade->total_score)->toBe(18.0);
    expect($rubricGrade->items->count())->toBe(2);
    expect($rubricGrade->items[0]->criterion_name)->toBe('Clarity');
    expect($rubricGrade->items[0]->level_name)->toBe('Excellent');
});

test('question import export service previews, imports, and exports questions', function () {
    $importService = app(QuestionImportExportService::class);

    $topic = Topic::create([
        'course_id' => $this->course->id,
        'title' => 'Database Normalization',
    ]);

    $giftContent = "// Question 1\n::1NF Definition:: What is 1NF? {\n  =Atomic values\n  ~Repeating groups\n}\n";

    $preview = $importService->previewImport($giftContent, 'gift');
    expect($preview['total_questions'])->toBe(1);
    expect($preview['valid_questions'])->toBe(1);

    $count = $importService->importQuestions($topic, $preview['questions']);
    expect($count)->toBe(1);
    expect(Question::where('topic_id', $topic->id)->count())->toBe(1);

    $exportOutput = $importService->exportQuestions($topic, 'json');
    expect($exportOutput)->toContain('What is 1NF?');
});

test('bulk enrollment service previews and executes student CSV enrollment', function () {
    $bulkService = app(BulkEnrollmentService::class);

    $csvContent = "email,name\nstudent1@test.com,Student One\nstudent2@test.com,Student Two\n";

    $preview = $bulkService->previewCsv($this->course, $csvContent);
    expect($preview['total_rows'])->toBe(2);
    expect($preview['ready_to_enroll'])->toBe(2);

    $result = $bulkService->executeEnrollment($this->course, $preview['rows']);
    expect($result['enrolled'])->toBe(2);
    expect($result['created_users'])->toBe(2);
    expect($this->course->students()->count())->toBe(3); // 1 initial + 2 new
});
