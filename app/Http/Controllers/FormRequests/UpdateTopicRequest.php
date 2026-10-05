<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTopicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'curriculum_text' => 'nullable|string',
        ];
    }
}
