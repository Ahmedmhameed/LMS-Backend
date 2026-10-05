<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApiJourneyTraceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->registerPermissions(app(Gate::class));
        foreach (['admin', 'teacher', 'student'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function reg(string $name, string $email, string $role): User
    {
        $r = $this->postJson('/api/v1/auth/register', [
            'name' => $name, 'email' => $email,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);
        $this->assertEquals(201, $r->status(), 'register '.$email.' -> '.$r->status());

        $user = User::where('email', $email)->first();
        if ($role !== 'student') {
            $user->syncRoles([$role]);
        }

        return $user;
    }

    private function show(string $label, $resp): void
    {
        fwrite(STDERR, "\n=== $label (HTTP ".$resp->status().") ===\n");
        $body = $resp->getContent();
        fwrite(STDERR, $body === '' ? '(empty body)' : json_encode(json_decode($body), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    }

    public function test_full_api_journey(): void
    {
        $teacher = $this->reg('Ms Teacher', 'teacher@example.com', 'teacher');
        $student = $this->reg('Sam Student', 'student@example.com', 'student');

        $T = fn () => $this->actingAs($teacher, 'sanctum');
        $S = fn () => $this->actingAs($student, 'sanctum');

        // 1. Teacher creates course
        $r = $T()->postJson('/api/v1/courses', ['name' => 'Calculus 101', 'ai_grading_mode' => 'auto_release']);
        $this->show('POST /courses', $r);
        $courseId = $r->json('data.id');

        // 2. Teacher creates topic
        $r = $T()->postJson("/api/v1/courses/{$courseId}/topics", ['title' => 'Limits']);
        $this->show('POST /courses/{course}/topics', $r);
        $topicId = $r->json('data.id');

        // 3. Teacher creates question
        $r = $T()->postJson("/api/v1/topics/{$topicId}/questions", [
            'type' => 'mcq', 'prompt' => '2 + 2 = ?',
            'options' => ['A' => '3', 'B' => '4'], 'correct_option' => 'B', 'points' => 5,
        ]);
        $this->show('POST /topics/{topic}/questions', $r);
        $questionId = $r->json('data.id');

        // 4. Teacher builds assignment
        $r = $T()->postJson("/api/v1/courses/{$courseId}/assignments", [
            'title' => 'Midterm', 'ai_grading_mode' => 'auto_release',
        ]);
        $this->show('POST /courses/{course}/assignments', $r);
        $assignmentId = $r->json('data.id');

        // 4b. Teacher attaches the question to the assignment
        $r = $T()->postJson("/api/v1/assignments/{$assignmentId}/questions", ['question_id' => $questionId]);
        $this->show('POST /assignments/{assignment}/questions (attach)', $r);

        // 4c. Teacher publishes assignment
        $r = $T()->postJson("/api/v1/assignments/{$assignmentId}/publish");
        $this->show('POST /assignments/{assignment}/publish', $r);
        $this->assertEquals('published', Assignment::find($assignmentId)->status->value);

        // 5. Teacher enrolls the student
        $r = $T()->postJson("/api/v1/courses/{$courseId}/students", ['user_id' => $student->id]);
        $this->show('POST /courses/{course}/students (enroll student)', $r);
        $this->assertContains($student->id, Course::find($courseId)->students->pluck('id')->all());

        // 6. Student creates submission
        $r = $S()->postJson("/api/v1/assignments/{$assignmentId}/submissions");
        $this->show('POST /assignments/{assignment}/submissions', $r);
        $submissionId = $r->json('data.id');

        // 7. Student saves answers
        $r = $S()->putJson("/api/v1/submissions/{$submissionId}/answers", [
            'answers' => [['question_id' => $questionId, 'selected_option' => 'B']],
        ]);
        $this->show('PUT /submissions/{submission}/answers', $r);

        // 8. Student submits
        $r = $S()->postJson("/api/v1/submissions/{$submissionId}/submit");
        $this->show('POST /submissions/{submission}/submit', $r);
        $this->assertEquals(SubmissionStatus::Submitted, Submission::find($submissionId)->status);

        // 9. Teacher releases grades
        $r = $T()->postJson("/api/v1/submissions/{$submissionId}/release");
        $this->show('POST /submissions/{submission}/release', $r);
        $this->assertEquals(SubmissionStatus::Released, Submission::find($submissionId)->status);

        // 10. Student views results
        $r = $S()->getJson("/api/v1/submissions/{$submissionId}/results");
        $this->show('GET /submissions/{submission}/results', $r);
        $this->assertEquals(5, $r->json('data.total_score'));

        // 11. Teacher review
        $r = $T()->getJson("/api/v1/submissions/{$submissionId}/review");
        $this->show('GET /submissions/{submission}/review', $r);

        $this->assertTrue(true);
    }
}
