<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class RejectAiDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => 'required|string|max:2000',
        ];
    }
}
