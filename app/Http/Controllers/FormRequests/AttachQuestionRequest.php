<?php

namespace App\Http\Controllers\FormRequests;

use App\Models\Assignment;
use Illuminate\Foundation\Http\FormRequest;

final class AttachQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('assignment');
        return $this->user()->can('update', $assignment);
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'exists:questions,id'],
            'points_override' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
