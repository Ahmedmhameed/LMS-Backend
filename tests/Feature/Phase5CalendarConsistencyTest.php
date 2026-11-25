<?php

use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;
use App\Services\Calendar\CalendarService;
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

    $this->student = User::factory()->create();
    $this->student->assignRole('student');

    $this->course = Course::create([
        'name' => 'History 101',
        'teacher_id' => $this->teacher->id,
        'ai_grading_mode' => 'auto_release',
    ]);
    $this->course->students()->attach($this->student->id);
});

test('calendar service reflects extension-adjusted effective due date for student', function () {
    $baseDue = now()->addDays(2)->startOfSecond();
    $extendedDue = now()->addDays(5)->startOfSecond();

    $assignment = Assignment::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Term Paper',
        'due_at' => $baseDue,
        'status' => 'published',
    ]);

    $calendarService = app(CalendarService::class);

    // Initial calendar event date matches base due date
    $eventsBefore = $calendarService->getEventsForUser($this->student);
    $assignmentEventBefore = $eventsBefore->firstWhere('source_id', $assignment->id);
    expect($assignmentEventBefore['starts_at'])->toBe($baseDue->toIso8601String());

    // Grant extension
    AssignmentExtension::create([
        'assignment_id' => $assignment->id,
        'student_id' => $this->student->id,
        'extended_due_at' => $extendedDue,
        'created_by' => $this->teacher->id,
    ]);

    // Extended calendar event date matches effective extension due date
    $eventsAfter = $calendarService->getEventsForUser($this->student);
    $assignmentEventAfter = $eventsAfter->firstWhere('source_id', $assignment->id);
    expect($assignmentEventAfter['starts_at'])->toBe($extendedDue->toIso8601String());
});

test('calendar service reflects both available_from and available_until quiz events', function () {
    $startDate = now()->addDays(1)->startOfSecond();
    $dueDate = now()->addDays(3)->startOfSecond();

    $quiz = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Pop Quiz',
        'available_from' => $startDate,
        'available_until' => $dueDate,
        'status' => 'published',
    ]);

    $calendarService = app(CalendarService::class);
    $events = $calendarService->getEventsForUser($this->student);

    $startEvent = $events->firstWhere('id', "quiz-start-{$quiz->id}");
    $dueEvent = $events->firstWhere('id', "quiz-due-{$quiz->id}");

    expect($startEvent)->not->toBeNull();
    expect($startEvent['event_type'])->toBe('quiz_start');
    expect($startEvent['starts_at'])->toBe($startDate->toIso8601String());

    expect($dueEvent)->not->toBeNull();
    expect($dueEvent['event_type'])->toBe('quiz_due');
    expect($dueEvent['starts_at'])->toBe($dueDate->toIso8601String());
});

test('calendar service handles start-only, due-only, neither, and draft quiz events accurately', function () {
    $date = now()->addDays(2)->startOfSecond();

    // 1. Start only
    $qStartOnly = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Start Only Quiz',
        'available_from' => $date,
        'available_until' => null,
        'status' => 'published',
    ]);

    // 2. Due only
    $qDueOnly = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Due Only Quiz',
        'available_from' => null,
        'available_until' => $date,
        'status' => 'published',
    ]);

    // 3. Draft quiz
    $qDraft = Quiz::create([
        'course_id' => $this->course->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Draft Quiz',
        'available_from' => $date,
        'available_until' => $date,
        'status' => 'draft',
    ]);

    $calendarService = app(CalendarService::class);
    $events = $calendarService->getEventsForUser($this->student);

    expect($events->firstWhere('id', "quiz-start-{$qStartOnly->id}"))->not->toBeNull();
    expect($events->firstWhere('id', "quiz-due-{$qStartOnly->id}"))->toBeNull();

    expect($events->firstWhere('id', "quiz-start-{$qDueOnly->id}"))->toBeNull();
    expect($events->firstWhere('id', "quiz-due-{$qDueOnly->id}"))->not->toBeNull();

    expect($events->firstWhere('source_id', $qDraft->id))->toBeNull();
});

test('calendar service enforces course authorization filtering when course_id filter is passed', function () {
    $unauthorizedCourse = Course::create([
        'name' => 'Secret Physics 404',
        'teacher_id' => $this->teacher->id,
    ]);

    $quiz = Quiz::create([
        'course_id' => $unauthorizedCourse->id,
        'teacher_id' => $this->teacher->id,
        'title' => 'Unenrolled Student Quiz',
        'available_until' => now()->addDays(2),
        'status' => 'published',
    ]);

    $calendarService = app(CalendarService::class);

    $teacherEvents = $calendarService->getEventsForUser($this->teacher, courseId: $unauthorizedCourse->id);
    expect($teacherEvents->pluck('id')->all())->toBe(["quiz-due-{$quiz->id}"]);

    $events = $calendarService->getEventsForUser($this->student, courseId: $unauthorizedCourse->id);
    expect($events)->toBeEmpty();
});
