<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class AiQuestionGenerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'count' => 'required|integer|min:1|max:20',
            'types' => 'required|array|min:1',
            'types.*' => 'string|in:mcq,true_false,short_answer,essay',
            'difficulty' => 'required|string|in:easy,medium,hard',
        ];
    }
}
