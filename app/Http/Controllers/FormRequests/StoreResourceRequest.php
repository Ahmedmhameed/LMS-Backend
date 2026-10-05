<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class StoreResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:file,url,page'],
            'file' => ['required_if:type,file', 'file', 'max:20480'],
            'external_url' => ['required_if:type,url', 'nullable', 'url', 'max:2048'],
            'content_html' => ['required_if:type,page', 'nullable', 'string'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
        ];
    }
}
