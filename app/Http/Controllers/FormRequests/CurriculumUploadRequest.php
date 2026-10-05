<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class CurriculumUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'curriculum_file' => 'required|file|mimes:pdf,txt,docx,doc|max:10240',
        ];
    }
}
