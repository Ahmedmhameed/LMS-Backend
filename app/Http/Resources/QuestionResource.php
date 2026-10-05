<?php

namespace App\Http\Resources;

use App\Enums\QuestionType;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Question
 * @property bool|null $is_attached
 */
class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prompt' => $this->prompt,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'points' => $this->points,
            'difficulty' => $this->difficulty?->value,
            'status' => $this->status->value,
            'source' => $this->source->value,
            'options' => $this->when($this->type === QuestionType::MultipleChoice, $this->options),
            'model_answer' => $this->when($request->user()?->hasRole('admin') || $request->user()?->hasRole('teacher'), $this->model_answer),
            'rubric' => $this->when($request->user()?->hasRole('admin') || $request->user()?->hasRole('teacher'), $this->rubric),
            'correct_option' => $this->when($request->user()?->hasRole('admin') || $request->user()?->hasRole('teacher'), $this->correct_option),
            'is_attached' => $this->when(isset($this->is_attached), fn () => (bool) $this->is_attached),
        ];
    }
}
