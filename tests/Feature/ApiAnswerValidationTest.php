<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApiAnswerValidationTest extends TestCase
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

    public function test_out_of_range_score_returns_422(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');

        $course->students()->attach($student->id);

        $question = Question::factory()->for($topic)->mcq()->approved()->create([
            'options' => ['A' => 'True', 'B' => 'False'],
            'correct_option' => 'A',
            'points' => 5,
        ]);

        $submission = Submission::factory()->for($assignment)->forStudent($student)->create();
        $answer = Answer::factory()->for($submission)->forQuestion($question)->create([
            'selected_option' => 'A',
        ]);

        $token = $teacher->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);

        $this->putJson("/api/v1/assignments/{$assignment->id}/submissions/{$submission->id}/answers/{$answer->id}", [
            'score' => 10,
            'feedback' => 'Nice work',
        ])->assertStatus(422);

        $this->putJson("/api/v1/assignments/{$assignment->id}/submissions/{$submission->id}/answers/{$answer->id}", [
            'score' => -1,
            'feedback' => 'Nice work',
        ])->assertStatus(422);

        $this->putJson("/api/v1/assignments/{$assignment->id}/submissions/{$submission->id}/answers/{$answer->id}", [
            'score' => 5,
            'feedback' => 'Nice work',
        ])->assertStatus(200);
    }
}
