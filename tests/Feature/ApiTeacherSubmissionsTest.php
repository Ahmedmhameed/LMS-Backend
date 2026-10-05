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

class ApiTeacherSubmissionsTest extends TestCase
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

    public function test_teacher_sees_only_own_submissions_via_teacher_index(): void
    {
        $teacherA = User::factory()->create()->syncRoles('teacher');
        $teacherB = User::factory()->create()->syncRoles('teacher');

        $courseA = Course::factory()->create(['teacher_id' => $teacherA->id]);
        $courseB = Course::factory()->create(['teacher_id' => $teacherB->id]);

        $topicA = Topic::factory()->for($courseA)->create();
        $topicB = Topic::factory()->for($courseB)->create();

        $assignmentA = Assignment::factory()->for($courseA)->forTeacher($teacherA)->published()->create();
        $assignmentB = Assignment::factory()->for($courseB)->forTeacher($teacherB)->published()->create();

        $student = User::factory()->create()->syncRoles('student');

        $submissionA = Submission::factory()->for($assignmentA)->forStudent($student)->submitted()->create();
        $submissionB = Submission::factory()->for($assignmentB)->forStudent($student)->submitted()->create();

        $tokenA = $teacherA->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$tokenA);

        $response = $this->getJson('/api/v1/teacher/submissions');
        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $submissionA->id);
        $response->assertJsonPath('data.0.assignment_id', $assignmentA->id);
        $response->assertJsonPath('data.0.assignment_title', $assignmentA->title);
        $response->assertJsonPath('data.0.student_name', $student->name);
    }

    public function test_teacher_does_not_see_another_teachers_submissions_via_teacher_index(): void
    {
        $teacherA = User::factory()->create()->syncRoles('teacher');
        $teacherB = User::factory()->create()->syncRoles('teacher');

        $courseA = Course::factory()->create(['teacher_id' => $teacherA->id]);
        $courseB = Course::factory()->create(['teacher_id' => $teacherB->id]);

        $topicA = Topic::factory()->for($courseA)->create();
        $topicB = Topic::factory()->for($courseB)->create();

        $assignmentA = Assignment::factory()->for($courseA)->forTeacher($teacherA)->published()->create();
        $assignmentB = Assignment::factory()->for($courseB)->forTeacher($teacherB)->published()->create();

        $student = User::factory()->create()->syncRoles('student');

        $submissionA = Submission::factory()->for($assignmentA)->forStudent($student)->submitted()->create();
        $submissionB = Submission::factory()->for($assignmentB)->forStudent($student)->submitted()->create();

        $tokenA = $teacherA->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$tokenA);

        $response = $this->getJson('/api/v1/teacher/submissions');
        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonMissing([
            'data' => [
                ['id' => $submissionB->id],
            ],
        ]);
    }

    public function test_admin_sees_all_submissions_via_teacher_index(): void
    {
        $admin = User::factory()->create()->syncRoles('admin');
        $teacherA = User::factory()->create()->syncRoles('teacher');
        $teacherB = User::factory()->create()->syncRoles('teacher');

        $courseA = Course::factory()->create(['teacher_id' => $teacherA->id]);
        $courseB = Course::factory()->create(['teacher_id' => $teacherB->id]);

        $topicA = Topic::factory()->for($courseA)->create();
        $topicB = Topic::factory()->for($courseB)->create();

        $assignmentA = Assignment::factory()->for($courseA)->forTeacher($teacherA)->published()->create();
        $assignmentB = Assignment::factory()->for($courseB)->forTeacher($teacherB)->published()->create();

        $student = User::factory()->create()->syncRoles('student');

        $submissionA = Submission::factory()->for($assignmentA)->forStudent($student)->submitted()->create();
        $submissionB = Submission::factory()->for($assignmentB)->forStudent($student)->submitted()->create();

        $token = $admin->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);

        $response = $this->getJson('/api/v1/teacher/submissions');
        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');

        $ids = collect($response->json('data'))->pluck('id')->toArray();
        $this->assertContains($submissionA->id, $ids);
        $this->assertContains($submissionB->id, $ids);
    }

    public function test_student_cannot_access_teacher_submissions_endpoint(): void
    {
        $student = User::factory()->create()->syncRoles('student');
        $token = $student->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);

        $this->getJson('/api/v1/teacher/submissions')
            ->assertStatus(403);
    }

    public function test_teacher_submissions_includes_eager_loaded_relations(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');
        $submission = Submission::factory()->for($assignment)->forStudent($student)->submitted()->create();
        $question = Question::factory()->for($topic)->mcq()->approved()->create([
            'options' => ['A' => 'True', 'B' => 'False'],
            'correct_option' => 'A',
            'points' => 5,
        ]);
        Answer::factory()->for($submission)->forQuestion($question)->pendingAiReview()->create();

        $token = $teacher->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);

        $response = $this->getJson('/api/v1/teacher/submissions');
        $response->assertStatus(200);
        $response->assertJsonPath('data.0.student_name', $student->name);
        $response->assertJsonPath('data.0.assignment_title', $assignment->title);
        $response->assertJsonCount(1, 'data.0.answers');
        $response->assertJsonPath('data.0.answers.0.question.prompt', $question->prompt);
    }
}
