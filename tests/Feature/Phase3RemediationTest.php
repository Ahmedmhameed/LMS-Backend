<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use App\Services\Curriculum\CurriculumExtractionService;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class Phase3RemediationTest extends TestCase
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

    public function test_attaching_question_with_decimal_points_override_preserves_7_5_and_grades_7_5(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();
        $question = Question::factory()->for($topic)->mcq()->approved()->create([
            'options' => ['A' => 'True', 'B' => 'False'],
            'correct_option' => 'A',
            'points' => 5,
        ]);
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');
        $course->students()->attach($student->id);

        $this->actingAs($teacher, 'sanctum');

        // Attach question with decimal override 7.5
        $attachResponse = $this->postJson("/api/v1/assignments/{$assignment->id}/questions", [
            'question_id' => $question->id,
            'points_override' => 7.5,
        ]);

        $attachResponse->assertStatus(200);

        // Verify API returns float/decimal 7.5
        $this->assertDatabaseHas('assignment_question', [
            'assignment_id' => $assignment->id,
            'question_id' => $question->id,
            'points_override' => 7.5,
        ]);

        // Submit answer as student
        $this->actingAs($student, 'sanctum');
        $subResponse = $this->postJson("/api/v1/assignments/{$assignment->id}/submissions");
        $submissionId = $subResponse->json('data.id');

        $this->putJson("/api/v1/submissions/{$submissionId}/answers", [
            'answers' => [
                ['question_id' => $question->id, 'selected_option' => 'A'],
            ],
        ])->assertStatus(200);

        $answer = Answer::where('submission_id', $submissionId)->where('question_id', $question->id)->first();
        $this->assertEquals(7.5, (float) $answer->final_score);
    }

    public function test_docx_curriculum_extraction_extracts_paragraph_text(): void
    {
        $service = new CurriculumExtractionService;

        // Create a temporary valid DOCX ZIP structure
        $tempPath = tempnam(sys_get_temp_dir(), 'docx_test_').'.docx';
        $zip = new \ZipArchive;
        $zip->open($tempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $xmlContent = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body><w:p><w:r><w:t>Hello Word Curriculum Text</w:t></w:r></w:p></w:body></w:document>';
        $zip->addFromString('word/document.xml', $xmlContent);
        $zip->close();

        $file = new UploadedFile($tempPath, 'test.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $extracted = $service->extractText($file);

        @unlink($tempPath);

        $this->assertStringContainsString('Hello Word Curriculum Text', $extracted);
    }

    public function test_submitting_file_attempt_produces_non_null_checksum_without_warning(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
        $student = User::factory()->create()->syncRoles('student');
        $course->students()->attach($student->id);

        $file = UploadedFile::fake()->create('submission.pdf', 100, 'application/pdf');

        $submissionService = app(\App\Services\Assignment\AssignmentSubmissionService::class);
        $version = $submissionService->submitAttempt($assignment, $student, 'My submission text', [$file]);

        $this->assertNotNull($version->files->first()?->checksum);
        $this->assertEquals(32, strlen($version->files->first()->checksum));
    }
}
