<?php

namespace App\Http\Controllers\FormRequests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnswersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $submission = $this->route('submission');
        if ($submission) {
            $assignment = $submission->assignment;
            $attachedIds = $assignment->questions()->pluck('questions.id')->toArray();
            $topicIds = \App\Models\Question::whereIn('topic_id', $assignment->course->topics()->pluck('id'))->pluck('id')->toArray();
            $validQuestionIds = array_unique(array_merge($attachedIds, $topicIds));
        } else {
            $validQuestionIds = [];
        }

        return [
            'answers' => 'required|array',
            'answers.*.question_id' => [
                'required',
                'exists:questions,id',
                'in:'.implode(',', $validQuestionIds),
            ],
            'answers.*.answer_text' => 'nullable|string',
            'answers.*.selected_option' => 'nullable|string',
        ];
    }
}

