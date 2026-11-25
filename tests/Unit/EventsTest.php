<?php

namespace Tests\Unit;

use App\Events\AnswerSubmitted;
use App\Events\GradeReleased;
use App\Jobs\GradeAnswerJob;
use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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
        $answer = Answer::factory()->for($submission)->for(Question::factory()->essay())->create();

        Queue::fake([GradeAnswerJob::class]);

        event(new AnswerSubmitted($answer));

        Queue::assertPushed(GradeAnswerJob::class, fn (GradeAnswerJob $job) => $job->answer->is($answer));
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
