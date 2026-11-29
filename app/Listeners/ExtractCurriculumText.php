<?php

namespace App\Listeners;

use App\Enums\ExtractionStatus;
use App\Events\CurriculumUploaded;
use App\Exceptions\CurriculumExtractionException;
use App\Services\Curriculum\CurriculumExtractionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ExtractCurriculumText implements ShouldQueue
{
    use InteractsWithQueue;

    public int $timeout = 120;

    public int $tries = 2;

    public array $backoff = [30];

    public function handle(CurriculumUploaded $event): void
    {
        $topic = $event->topic;
        $filePath = $event->filePath;

        try {
            $fullPath = Storage::disk('local')->path($filePath);
            $file = new UploadedFile(
                $fullPath,
                $event->fileName,
                null,
                null,
                true
            );

            $service = app(CurriculumExtractionService::class);
            $text = $service->extractText($file);

            $topic->update([
                'curriculum_text' => $text,
                'extraction_status' => ExtractionStatus::Completed,
                'extraction_error' => null,
            ]);
        } catch (CurriculumExtractionException $e) {
            Log::warning('Curriculum extraction failed.', ['topic_id' => $topic->id, 'exception' => $e]);
            $topic->update([
                'curriculum_text' => null,
                'extraction_status' => ExtractionStatus::Failed,
                'extraction_error' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Curriculum extraction failed unexpectedly.', ['topic_id' => $topic->id, 'exception' => $e]);
            $topic->update([
                'curriculum_text' => null,
                'extraction_status' => ExtractionStatus::Failed,
                'extraction_error' => 'An unexpected error occurred during extraction.',
            ]);
        }
    }
}
