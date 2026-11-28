<?php

namespace App\Http\Controllers\FormRequests;

use App\Services\AI\AiCredentials;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $key = $this->input('api_key');
            if (is_string($key) && $key !== '' && preg_match('/\s/u', $key)) {
                $validator->errors()->add('api_key', 'The API key must not contain whitespace.');
            }
        }];
    }

    public function rules(): array
    {
        $modelKeys = implode(',', array_keys(config('ai.models')));

        return [
            'primary_model' => "sometimes|required|string|in:$modelKeys",
            'fallback_model' => "sometimes|required|string|in:$modelKeys",
            'timeout_ms' => 'sometimes|required|integer|min:500|max:120000',
            'max_retries' => 'sometimes|required|integer|min:1|max:10',
            'token_limit' => 'sometimes|required|integer|min:1|max:128000',
            'temperature' => 'sometimes|required|numeric|min:0|max:2',
            'api_key' => ['nullable', 'string', 'min:20', 'max:200'],
            'base_url' => ['bail', 'nullable', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (! AiCredentials::validBaseUrl($value)) {
                    $fail('The base URL must be a valid provider URL without embedded credentials, query, or fragment. Production requires HTTPS.');
                }
            }],
            'auto_release' => 'nullable|boolean',
            'review_required' => 'nullable|boolean',
        ];
    }
}
