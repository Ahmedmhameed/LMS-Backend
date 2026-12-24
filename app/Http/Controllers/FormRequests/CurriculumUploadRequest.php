<?php

namespace App\Http\Controllers\FormRequests;

use App\Models\Topic;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class CurriculumUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $topic = $this->route('topic');

        return $topic instanceof Topic && $this->user()->can('uploadCurriculum', $topic);
    }

    public function rules(): array
    {
        return [
            'curriculum_file' => [
                'bail', 'required', 'file', 'max:10240',
                function (string $attribute, UploadedFile $file, Closure $fail): void {
                    $extension = strtolower($file->getClientOriginalExtension());
                    $mime = $file->getMimeType();

                    if ($extension === 'doc' || $mime === 'application/msword') {
                        $fail('Legacy .doc files are not supported. Upload a .docx, .pdf, or .txt file.');

                        return;
                    }

                    $valid = match ($extension) {
                        'pdf' => $mime === 'application/pdf',
                        'txt' => $mime === 'text/plain',
                        'docx' => in_array($mime, ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)
                            && $this->isWordArchive($file),
                        default => false,
                    };

                    if (! $valid) {
                        $fail('The curriculum file content must match its .pdf, .docx, or .txt extension.');
                    }
                },
            ],
        ];
    }

    private function isWordArchive(UploadedFile $file): bool
    {
        $archive = new ZipArchive;
        if ($archive->open($file->getPathname()) !== true) {
            return false;
        }

        try {
            return $archive->locateName('[Content_Types].xml') !== false
                && $archive->locateName('word/document.xml') !== false;
        } finally {
            $archive->close();
        }
    }
}
