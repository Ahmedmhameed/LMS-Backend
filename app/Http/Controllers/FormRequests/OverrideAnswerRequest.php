<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class OverrideAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'teacher_score' => 'required|numeric|min:0',
            'teacher_feedback' => 'nullable|string|max:5000',
        ];
    }
}
