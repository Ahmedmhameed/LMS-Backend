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

class GradeReviewAuthorizationTest extends TestCase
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

    public function test_teacher_cannot_review_another_teachers_submission(): void
    {
        $teacherA = User::factory()->create()->syncRoles('teacher');
        $teacherB = User::factory()->create()->syncRoles('teacher');

        $courseA = Course::factory()->create(['teacher_id' => $teacherA->id]);
        $courseB = Course::factory()->create(['teacher_id' => $teacherB->id]);

        $topicA = Topic::factory()->for($courseA)->create();
        $topicB = Topic::factory()->for($courseB)->create();

        $assignmentA = Assignment::factory()->for($courseA)->forTeacher($teacherA)->published()->create();
        $assignmentB = Assignment::factory()->for($courseB)->forTeacher($teacherB)->published()->create();

        $studentA = User::factory()->create()->syncRoles('student');
        $studentB = User::factory()->create()->syncRoles('student');

        $submissionA = Submission::factory()->for($assignmentA)->forStudent($studentA)->submitted()->create();
        $submissionB = Submission::factory()->for($assignmentB)->forStudent($studentB)->submitted()->create();

        $questionA = Question::factory()->for($topicA)->approved()->create();
        $questionB = Question::factory()->for($topicB)->approved()->create();

        $answerA = Answer::factory()->for($submissionA)->forQuestion($questionA)->pendingAiReview()->create();
        $answerB = Answer::factory()->for($submissionB)->forQuestion($questionB)->pendingAiReview()->create();

        $this->actingAs($teacherA);

        $this->get("/submissions/{$submissionB->id}/grade")->assertStatus(403);

        $this->post("/submissions/{$submissionB->id}/override", [
            'answer_id' => $answerB->id,
            'teacher_score' => 15,
            'teacher_feedback' => 'Nice work',
        ])->assertStatus(403);

        $this->post("/submissions/{$submissionB->id}/release")->assertStatus(403);
    }

    public function test_teacher_can_review_own_submission(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');
        $submission = Submission::factory()->for($assignment)->forStudent($student)->submitted()->create();
        $question = Question::factory()->for($topic)->approved()->create();
        $answer = Answer::factory()->for($submission)->forQuestion($question)->pendingAiReview()->create();

        $this->actingAs($teacher);

        $this->get("/submissions/{$submission->id}/grade")->assertStatus(200);

        $this->post("/submissions/{$submission->id}/override", [
            'answer_id' => $answer->id,
            'teacher_score' => 15,
            'teacher_feedback' => 'Nice work',
        ])->assertStatus(302);

        $this->post("/submissions/{$submission->id}/release")->assertStatus(302);
    }
}
