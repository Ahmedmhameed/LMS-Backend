<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'ai_grading_mode' => 'required|string|in:review_required,auto_release',
            'teacher_id' => 'nullable|exists:users,id',
            'visibility' => 'nullable|string|in:public,hidden',
            'enrollment_mode' => 'nullable|string|in:auto_accept,approval_required,code_only',
        ];
    }
}
