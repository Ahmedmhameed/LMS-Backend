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

class ApiRateLimitTest extends TestCase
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

    public function test_ai_generate_endpoint_returns_429_after_five_requests(): void
    {
        \Illuminate\Support\Facades\Queue::fake();

        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $this->actingAs($teacher, 'sanctum');

        for ($i = 1; $i <= 5; $i++) {
            $response = $this->postJson("/api/v1/topics/{$topic->id}/ai-questions/generate", [
                'count' => 1,
                'types' => ['mcq'],
                'difficulty' => 'easy',
            ]);

            $response->assertStatus(202);
        }

        $this->postJson("/api/v1/topics/{$topic->id}/ai-questions/generate", [
            'count' => 1,
            'types' => ['mcq'],
            'difficulty' => 'easy',
        ])->assertStatus(429);
    }

    public function test_ai_grade_endpoint_returns_429_after_thirty_requests(): void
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

        $submission = Submission::factory()->for($assignment)->forStudent($student)->create([
            'status' => 'in_progress',
        ]);

        Answer::factory()->for($submission)->forQuestion($question)->create([
            'answer_text' => null,
            'selected_option' => null,
        ]);

        $this->actingAs($student, 'sanctum');

        for ($i = 1; $i <= 30; $i++) {
            $response = $this->putJson("/api/v1/submissions/{$submission->id}/answers", [
                'answers' => [
                    ['question_id' => $question->id, 'selected_option' => 'A'],
                ],
            ]);

            $response->assertStatus(200);
        }

        $this->putJson("/api/v1/submissions/{$submission->id}/answers", [
            'answers' => [
                ['question_id' => $question->id, 'selected_option' => 'A'],
            ],
        ])->assertStatus(429);
    }
}
