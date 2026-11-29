<?php

use App\Http\Resources\AiQuestionDraftResource;
use App\Models\AiQuestionDraft;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('scopes drafts and assessment question listings to the relevant access rules', function () {
    foreach (['teacher', 'student'] as $role) {
        Role::findOrCreate($role);
    }
    $teacher = User::factory()->create()->assignRole('teacher');
    $student = User::factory()->create()->assignRole('student');
    $outsider = User::factory()->create()->assignRole('student');
    $course = Course::factory()->forTeacher($teacher)->create();
    $course->students()->attach($student, ['status' => 'active']);
    $topic = Topic::factory()->create(['course_id' => $course->id]);
    [$visible, $quizQuestion, $hidden] = Question::factory()->count(3)->forTopic($topic)->mcq()->approved()->create()->all();
    $assignment = Assignment::factory()->forCourse($course)->forTeacher($teacher)->published()->create();
    $assignment->questions()->attach($visible, ['order' => 1]);
    $unpublished = Assignment::factory()->forCourse($course)->forTeacher($teacher)->draft()->create();
    $unpublished->questions()->attach($hidden, ['order' => 1]);
    $quiz = $course->quizzes()->create(['title' => 'Quiz', 'teacher_id' => $teacher->id, 'status' => 'published']);
    $quiz->questions()->attach($quizQuestion, ['order' => 1]);
    $draft = AiQuestionDraft::factory()->forTopic($topic)->pending()->create();
    $draftList = "/api/v1/topics/{$topic->id}/ai-questions/drafts";
    $draftShow = "/api/v1/ai-drafts/{$draft->id}";
    $courseQuestions = "/api/v1/courses/{$course->id}/questions";
    $topicQuestions = "/api/v1/topics/{$topic->id}/questions";

    $this->actingAs($teacher, 'sanctum');
    $this->getJson($draftList)->assertOk()->assertJsonStructure(['data' => [['generated_payload']]]);
    $this->getJson($draftShow)->assertOk()->assertJsonStructure(['data' => ['generated_payload']]);
    $this->getJson($courseQuestions)->assertOk()->assertJsonCount(3, 'data');

    $this->actingAs($student, 'sanctum');
    $this->getJson($draftList)->assertForbidden();
    $this->getJson($draftShow)->assertForbidden();
    $request = Request::create($draftShow)->setUserResolver(fn () => $student);
    expect((new AiQuestionDraftResource($draft))->resolve($request))->not->toHaveKey('generated_payload');

    foreach ([$courseQuestions, $topicQuestions] as $path) {
        $response = $this->getJson($path)->assertOk()->assertJsonCount(2, 'data');
        expect(collect($response->json('data'))->pluck('id')->sort()->values()->all())->toBe([$visible->id, $quizQuestion->id]);
        foreach ($response->json('data') as $question) {
            expect(array_intersect(['correct_option', 'model_answer', 'rubric', 'generated_payload'], array_keys($question)))->toBe([]);
        }
    }
    $this->getJson($courseQuestions."?assignment_id={$unpublished->id}")->assertOk()->assertJsonCount(0, 'data');
    $this->getJson($courseQuestions."?quiz_id={$quiz->id}")->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($outsider, 'sanctum');
    foreach ([$draftList, $draftShow, $courseQuestions, $topicQuestions] as $path) {
        $this->getJson($path)->assertForbidden();
    }
});
