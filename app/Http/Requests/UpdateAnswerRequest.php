<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $answer = $this->route('answer');
        $maxPoints = $answer?->question?->points ?? 100;

        return [
            'score' => "nullable|numeric|min:0|max:{$maxPoints}",
            'feedback' => 'nullable|string|max:5000',
        ];
    }
}
