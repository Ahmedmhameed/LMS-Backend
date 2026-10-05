<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $modelKeys = implode(',', array_keys(config('ai.models')));

        return [
            'primary_model' => "required|string|in:$modelKeys",
            'fallback_model' => "required|string|in:$modelKeys",
            'timeout_ms' => 'required|integer|min:500|max:120000',
            'max_retries' => 'required|integer|min:1|max:10',
            'token_limit' => 'required|integer|min:1|max:128000',
            'temperature' => 'required|numeric|min:0|max:2',
            'auto_release' => 'nullable|boolean',
            'review_required' => 'nullable|boolean',
        ];
    }
}
