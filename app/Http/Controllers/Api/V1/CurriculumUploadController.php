<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExtractionStatus;
use App\Events\CurriculumUploaded;
use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\CurriculumUploadRequest;
use App\Http\Resources\TopicResource;
use App\Models\Topic;

class CurriculumUploadController extends Controller
{
    public function store(CurriculumUploadRequest $request, Topic $topic)
    {
        $this->authorize('uploadCurriculum', $topic);

        $file = $request->file('curriculum_file');
        $storedPath = $file->store('curriculum', 'local');

        $topic->update([
            'curriculum_text' => null,
            'curriculum_file_path' => $storedPath,
            'extraction_status' => ExtractionStatus::Pending,
            'extraction_error' => null,
        ]);

        event(new CurriculumUploaded($topic, $storedPath, $file->getClientOriginalName()));

        return (new TopicResource($topic))
            ->additional(['message' => 'Curriculum uploaded. Text extraction is processing in the background.']);
    }
}
