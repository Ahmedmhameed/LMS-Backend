<?php

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('gates course content, assessments and progress on active enrollment', function (string $status) {
    Role::findOrCreate('student');
    $student = User::factory()->create()->assignRole('student');
    $course = Course::factory()->create(['status' => 'published']);
    $course->students()->attach($student, ['status' => $status]);
    $module = $course->modules()->create(['title' => 'Module', 'is_visible' => true, 'status' => 'published']);
    $lesson = $module->lessons()->create(['title' => 'Lesson', 'is_visible' => true, 'status' => 'published']);
    $assignment = Assignment::factory()->forCourse($course)->published()->withoutDueDate()->create(['teacher_id' => $course->teacher_id]);
    $topic = Topic::factory()->create(['course_id' => $course->id]);
    $question = Question::factory()->forTopic($topic)->mcq()->approved()->create();
    $quiz = $course->quizzes()->create(['title' => 'Quiz', 'teacher_id' => $course->teacher_id, 'status' => 'published']);
    $quiz->questions()->attach($question, ['order' => 1]);

    $this->actingAs($student, 'sanctum');
    $active = $status === 'active';
    foreach ([
        "courses/{$course->id}", "modules/{$module->id}", "lessons/{$lesson->id}",
        "assignments/{$assignment->id}", "quizzes/{$quiz->id}", "courses/{$course->id}/progress",
        "courses/{$course->id}/completion/eligibility",
    ] as $path) {
        $this->getJson('/api/v1/'.$path)->assertStatus($active ? 200 : 403);
    }
    $this->postJson("/api/v1/quizzes/{$quiz->id}/start")->assertStatus($active ? 201 : 403);
    $this->postJson("/api/v1/assignments/{$assignment->id}/attempts", ['submission_text' => 'Assignment response'])
        ->assertStatus($active ? 201 : 403);
})->with(['pending', 'suspended', 'cancelled', 'active']);
