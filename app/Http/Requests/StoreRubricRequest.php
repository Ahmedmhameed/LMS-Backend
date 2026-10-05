<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRubricRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*.name' => ['required', 'string', 'max:255'],
            'criteria.*.description' => ['nullable', 'string'],
            'criteria.*.weight' => ['nullable', 'numeric', 'min:0'],
            'criteria.*.levels' => ['required', 'array', 'min:1'],
            'criteria.*.levels.*.name' => ['required', 'string', 'max:255'],
            'criteria.*.levels.*.description' => ['nullable', 'string'],
            'criteria.*.levels.*.points' => ['required', 'numeric', 'min:0'],
        ];
    }
}
