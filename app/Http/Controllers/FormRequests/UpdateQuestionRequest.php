<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => 'required|string|in:mcq,true_false,short_answer,essay',
            'prompt' => 'required|string',
            'options' => 'nullable|array|min:2',
            'options.*' => 'string',
            'correct_option' => 'nullable|string',
            'model_answer' => 'nullable|string',
            'rubric' => 'nullable|array',
            'points' => 'required|integer|min:1',
            'difficulty' => 'nullable|string|in:easy,medium,hard',
        ];
    }
}
