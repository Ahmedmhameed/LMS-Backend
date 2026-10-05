<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class SelfEnrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string'],
        ];
    }
}
