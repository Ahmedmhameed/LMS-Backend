<?php

namespace App\Http\Requests\Teacher;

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
            'draft_id' => 'required|exists:ai_question_drafts,id',
            'reason' => 'required|string|max:2000',
        ];
    }
}
