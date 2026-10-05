<?php

namespace App\Http\Controllers;

use App\Enums\ExtractionStatus;
use App\Events\CurriculumUploaded;
use App\Models\Topic;
use Illuminate\Http\Request;

class CurriculumUploadController extends Controller
{
    public function store(Request $request, Topic $topic)
    {
        $this->authorize('uploadCurriculum', $topic);

        $request->validate([
            'curriculum_file' => 'required|file|mimes:pdf,txt,docx,doc|max:10240',
        ]);

        $file = $request->file('curriculum_file');
        $storedPath = $file->store('curriculum', 'local');

        $topic->update([
            'curriculum_text' => null,
            'curriculum_file_path' => $storedPath,
            'extraction_status' => ExtractionStatus::Pending,
            'extraction_error' => null,
        ]);

        event(new CurriculumUploaded($topic, $storedPath, $file->getClientOriginalName()));

        return back()->with('status', 'Curriculum uploaded. Text extraction is processing in the background.');
    }
}
