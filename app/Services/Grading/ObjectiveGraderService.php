<?php

namespace App\Services\Grading;

use App\Enums\GradedBy;
use App\Models\Answer;
use App\Models\Question;

class ObjectiveGraderService
{
    public function gradeOption(Question $question, ?string $selectedOption): bool
    {
        if ($selectedOption === null) {
            return false;
        }

        return trim((string) $selectedOption) === trim((string) $question->correct_option);
    }

    public function grade(Answer $answer, ?float $overridePoints = null): void
    {
        $question = $answer->question;
        $selected = $answer->selected_option;

        if ($question->type->requiresAiGrading()) {
            return;
        }

        if ($selected === null) {
            $answer->update([
                'final_score' => 0,
                'graded_by' => GradedBy::System->value,
            ]);

            return;
        }

        $isCorrect = $this->gradeOption($question, $selected);

        $maxPoints = $question->points;
        if ($overridePoints !== null) {
            $maxPoints = $overridePoints;
        } elseif ($answer->submission && $answer->submission->assignment_id) {
            if ($answer->submission->relationLoaded('assignment') && $answer->submission->assignment->relationLoaded('questions')) {
                $pivot = $answer->submission->assignment->questions
                    ->firstWhere('id', $question->id)?->pivot;
                if ($pivot && $pivot->points_override !== null) {
                    $maxPoints = (float) $pivot->points_override;
                }
            } else {
                $pivot = $question->assignments()
                    ->where('assignment_id', $answer->submission->assignment_id)
                    ->first()?->pivot;
                if ($pivot && $pivot->points_override !== null) {
                    $maxPoints = (float) $pivot->points_override;
                }
            }
        }

        $finalScore = $isCorrect ? $maxPoints : 0;

        $answer->update([
            'final_score' => $finalScore,
            'graded_by' => GradedBy::System->value,
        ]);
    }

}
