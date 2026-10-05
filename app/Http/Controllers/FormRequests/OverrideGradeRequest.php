<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class OverrideGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'override_score' => ['required', 'numeric', 'min:0'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
