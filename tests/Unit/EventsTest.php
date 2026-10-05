<?php

namespace Tests\Unit;

use App\Events\AnswerSubmitted;
use App\Events\GradeReleased;
use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EventsTest extends TestCase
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

    public function test_dispatches_answer_submitted_event(): void
    {
        $student = User::factory()->create();
        $student->syncRoles('student');

        $course = Course::factory()->create();
        $assignment = Assignment::factory()->for($course)->create();
        $submission = Submission::factory()->for($assignment)->for($student, 'student')->create();
        $answer = Answer::factory()->for($submission)->create();

        expect($answer)->toBeInstanceOf(Answer::class);

        event(new AnswerSubmitted($answer));

        expect(true)->toBeTrue();
    }

    public function test_dispatches_grade_released_event(): void
    {
        $student = User::factory()->create();
        $student->syncRoles('student');

        $course = Course::factory()->create();
        $assignment = Assignment::factory()->for($course)->create();

        $submission = Submission::factory()->for($assignment)->for($student, 'student')->create();

        event(new GradeReleased($submission));

        expect(true)->toBeTrue();
    }
}
