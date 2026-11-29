<?php

namespace Tests\Feature;

use App\Enums\ExtractionStatus;
use App\Events\CurriculumUploaded;
use App\Listeners\ExtractCurriculumText;
use App\Models\Course;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CurriculumExtractionTest extends TestCase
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

    private function teacher(): User
    {
        return User::factory()->create()->syncRoles('teacher');
    }

    public function test_pdf_upload_triggers_extraction_job_and_sets_pending_status(): void
    {
        Event::fake([CurriculumUploaded::class]);

        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('syllabus.pdf', file_get_contents(__DIR__.'/../Fixtures/valid_test.pdf'));

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.extraction_status', 'pending');

        $topic->refresh();
        $this->assertEquals('pending', $topic->extraction_status->value);
        $this->assertNull($topic->curriculum_text);
        $this->assertNotNull($topic->curriculum_file_path);

        Event::assertDispatched(CurriculumUploaded::class, function (CurriculumUploaded $event) use ($topic) {
            return $event->topic->id === $topic->id
                && $event->fileName === 'syllabus.pdf';
        });
    }

    public function test_extraction_job_extracts_pdf_text_and_sets_completed(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('syllabus.pdf', file_get_contents(__DIR__.'/../Fixtures/valid_test.pdf'));
        $storedPath = $file->store('curriculum', 'local');

        $topic->update([
            'curriculum_file_path' => $storedPath,
            'extraction_status' => ExtractionStatus::Pending,
        ]);

        $event = new CurriculumUploaded($topic, $storedPath, 'syllabus.pdf');
        $listener = new ExtractCurriculumText;
        $listener->handle($event);

        $topic->refresh();
        $this->assertEquals('completed', $topic->extraction_status->value);
        $this->assertStringContainsString('Hello World', $topic->curriculum_text);
        $this->assertNull($topic->extraction_error);
    }

    public function test_extraction_job_handles_corrupted_pdf_and_sets_failed(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('corrupt.pdf', 'This is not a real PDF file.');
        $storedPath = $file->store('curriculum', 'local');

        $topic->update([
            'curriculum_file_path' => $storedPath,
            'extraction_status' => ExtractionStatus::Pending,
        ]);

        $event = new CurriculumUploaded($topic, $storedPath, 'corrupt.pdf');
        $listener = new ExtractCurriculumText;
        $listener->handle($event);

        $topic->refresh();
        $this->assertEquals('failed', $topic->extraction_status->value);
        $this->assertNull($topic->curriculum_text);
        $this->assertNotNull($topic->extraction_error);
    }

    public function test_pdf_upload_extracts_text_end_to_end(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('syllabus.pdf', file_get_contents(__DIR__.'/../Fixtures/valid_test.pdf'));

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.extraction_status', 'pending');

        $topic->refresh();
        $this->assertEquals('completed', $topic->extraction_status->value);
        $this->assertStringContainsString('Hello World', $topic->curriculum_text);
        $this->assertNull($topic->extraction_error);
    }

    public function test_document_limits_reject_files_without_storing_text(): void
    {
        config(['curriculum.max_pdf_pages' => 1]);
        $this->assertExtraction(
            UploadedFile::fake()->createWithContent('two-pages.pdf', $this->twoPagePdf()),
            ExtractionStatus::Failed,
            'PDF exceeds the maximum allowed page count of 1.',
        );

        $this->assertExtraction(
            $this->docx(str_repeat(' ', 5 * 1024 * 1024 + 1)),
            ExtractionStatus::Failed,
            'DOCX document XML exceeds the maximum allowed size.',
        );

        config(['curriculum.max_docx_uncompressed_bytes' => 1024]);
        $this->assertExtraction(
            $this->docx($this->wordXml('Notes'), extraBytes: 1024),
            ExtractionStatus::Failed,
            'DOCX exceeds the maximum allowed uncompressed size.',
        );
    }

    public function test_small_docx_extracts_and_document_type_declarations_are_rejected(): void
    {
        $this->assertExtraction($this->docx($this->wordXml('Lesson notes')), ExtractionStatus::Completed, 'Lesson notes');

        $reference = UploadedFile::fake()->createWithContent('marker.txt', 'Private fixture marker');
        $xml = '<!DOCTYPE w:document [<!ENTITY marker SYSTEM "file://'.$reference->getPathname().'">]>'
            .$this->wordXml('&marker;');
        $this->assertExtraction(
            $this->docx($xml),
            ExtractionStatus::Failed,
            'Unable to parse the curriculum DOCX.',
        );
    }

    public function test_listener_declares_queue_limits(): void
    {
        $listener = new ExtractCurriculumText;
        $this->assertSame(120, $listener->timeout);
        $this->assertSame(2, $listener->tries);
        $this->assertSame([30], $listener->backoff);
    }

    private function assertExtraction(UploadedFile $file, ExtractionStatus $status, string $result): void
    {
        Storage::fake('local');
        $topic = Topic::factory()->for(Course::factory()->forTeacher($this->teacher()))->create();
        $path = $file->store('curriculum', 'local');
        (new ExtractCurriculumText)->handle(new CurriculumUploaded($topic, $path, $file->getClientOriginalName()));
        $topic->refresh();

        $this->assertSame($status, $topic->extraction_status);
        if ($status === ExtractionStatus::Failed) {
            $this->assertNull($topic->curriculum_text);
            $this->assertSame($result, $topic->extraction_error);
        } else {
            $this->assertSame($result, $topic->curriculum_text);
            $this->assertNull($topic->extraction_error);
        }
    }

    private function docx(string $xml, int $extraBytes = 0): UploadedFile
    {
        if (! extension_loaded('zip') || ! extension_loaded('dom') || ! extension_loaded('fileinfo')) {
            $this->markTestSkipped('DOCX extraction requires zip, dom and fileinfo.');
        }

        $file = UploadedFile::fake()->create('test.docx');
        $archive = new \ZipArchive;
        $this->assertTrue($archive->open($file->getPathname(), \ZipArchive::OVERWRITE));
        $this->assertTrue($archive->addFromString('word/document.xml', $xml));
        $this->assertTrue($archive->setCompressionName('word/document.xml', \ZipArchive::CM_STORE));
        if ($extraBytes > 0) {
            $this->assertTrue($archive->addFromString('word/media/extra', str_repeat('0', $extraBytes)));
        }
        $this->assertTrue($archive->close());

        return $file;
    }

    private function wordXml(string $content): string
    {
        return '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body><w:p><w:r><w:t>'.$content.'</w:t></w:r></w:p></w:body></w:document>';
    }

    private function twoPagePdf(): string
    {
        $pdf = "%PDF-1.4\n";
        $offsets = '';
        foreach ([
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>',
        ] as $index => $object) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        return $pdf."xref\n0 5\n0000000000 65535 f \n".$offsets
            ."trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }

    public function test_rejects_non_pdf_content_with_pdf_extension(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $temp = UploadedFile::fake()->createWithContent('syllabus.pdf', 'This is not a real PDF file.');
        $file = new UploadedFile($temp->getPathname(), 'syllabus.pdf', 'application/pdf', UPLOAD_ERR_OK, true);

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('curriculum_file');
    }

    public function test_docx_upload_still_works_via_event_listener(): void
    {
        Event::fake([CurriculumUploaded::class]);

        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $temp = UploadedFile::fake()->create('notes.docx');
        $archive = new \ZipArchive;
        $this->assertTrue($archive->open($temp->getPathname(), \ZipArchive::OVERWRITE));
        $archive->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $archive->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>');
        $archive->close();
        $file = new UploadedFile($temp->getPathname(), 'notes.docx', null, UPLOAD_ERR_OK, true);

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.extraction_status', 'pending');

        Event::assertDispatched(CurriculumUploaded::class, function (CurriculumUploaded $event) use ($topic) {
            return $event->topic->id === $topic->id;
        });
    }

    public function test_plain_text_upload_still_works_via_event_listener(): void
    {
        Event::fake([CurriculumUploaded::class]);

        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Plain text content for testing.');

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.extraction_status', 'pending');

        Event::assertDispatched(CurriculumUploaded::class, function (CurriculumUploaded $event) use ($topic) {
            return $event->topic->id === $topic->id;
        });
    }

    public function test_topic_resource_includes_extraction_status(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create([
            'extraction_status' => ExtractionStatus::Completed,
            'curriculum_text' => 'Some text',
        ]);

        $response = $this->actingAs($teacher, 'sanctum')
            ->getJson("/api/v1/topics/{$topic->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.extraction_status', 'completed')
            ->assertJsonPath('data.extraction_error', null);
    }

    public function test_rejects_php_script_upload(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('exploit.php', '<?php system($_GET["cmd"]); ?>');

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['curriculum_file']);
    }

    public function test_rejects_html_upload(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('malicious.html', '<script>alert("xss")</script>');

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['curriculum_file']);
    }

    public function test_rejects_executable_file_upload(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('payload.sh', '#!/bin/bash\nrm -rf /');

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['curriculum_file']);
    }

    public function test_rejects_oversized_file_upload(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'); // 10.001 MB

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['curriculum_file']);
    }

    public function test_rejects_unauthorized_user_upload(): void
    {
        $student = User::factory()->create()->syncRoles('student');
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('syllabus.txt', 'Valid text content');

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(403);
    }

    public function test_curriculum_stored_outside_public_storage(): void
    {
        $teacher = $this->teacher();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $file = UploadedFile::fake()->createWithContent('syllabus.txt', 'Secure text content.');

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/topics/{$topic->id}/curriculum", [
                'curriculum_file' => $file,
            ])
            ->assertStatus(200);

        $topic->refresh();
        $this->assertStringStartsWith('curriculum/', $topic->curriculum_file_path);

        // Assert file exists on private local disk, NOT public disk
        Storage::disk('local')->assertExists($topic->curriculum_file_path);
        Storage::disk('public')->assertMissing($topic->curriculum_file_path);
    }
}
