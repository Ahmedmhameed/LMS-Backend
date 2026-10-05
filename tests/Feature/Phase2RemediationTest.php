<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class Phase2RemediationTest extends TestCase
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

    public function test_course_questions_endpoint_returns_all_topics_questions_and_attached_flag(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);

        $topic1 = Topic::factory()->for($course)->create();
        $topic2 = Topic::factory()->for($course)->create();

        $question1 = Question::factory()->for($topic1)->mcq()->approved()->create(['prompt' => 'Question 1']);
        $question2 = Question::factory()->for($topic2)->mcq()->approved()->create(['prompt' => 'Question 2']);

        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $assignment->questions()->attach($question1->id);

        $this->actingAs($teacher, 'sanctum');

        // Test without assignment_id
        $response = $this->getJson("/api/v1/courses/{$course->id}/questions");
        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');

        // Test with assignment_id
        $responseWithAssignment = $this->getJson("/api/v1/courses/{$course->id}/questions?assignment_id={$assignment->id}");
        $responseWithAssignment->assertStatus(200);

        $data = $responseWithAssignment->json('data');
        $q1Data = collect($data)->firstWhere('id', $question1->id);
        $q2Data = collect($data)->firstWhere('id', $question2->id);

        $this->assertTrue($q1Data['is_attached']);
        $this->assertFalse($q2Data['is_attached']);
    }

    public function test_attaching_question_end_to_end_succeeds(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $question = Question::factory()->for($topic)->mcq()->approved()->create();
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();

        $this->actingAs($teacher, 'sanctum');

        $response = $this->postJson("/api/v1/assignments/{$assignment->id}/questions", [
            'question_id' => $question->id,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('assignment_question', [
            'assignment_id' => $assignment->id,
            'question_id' => $question->id,
        ]);
    }
}
