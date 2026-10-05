<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class SaveQuizAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'answer_text' => ['nullable', 'string'],
            'selected_option' => ['nullable', 'string'],
        ];
    }
}
