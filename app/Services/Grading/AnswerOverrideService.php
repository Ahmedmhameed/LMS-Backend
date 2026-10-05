<?php

namespace App\Services\Grading;

use App\Enums\GradedBy;
use App\Models\Answer;
use App\Models\User;

class AnswerOverrideService
{
    public function override(Answer $answer, int $newScore, ?string $feedback, User $teacher): void
    {
        $answer->update([
            'teacher_score' => $newScore,
            'teacher_feedback' => $feedback,
            'final_score' => $newScore,
            'graded_by' => GradedBy::Teacher->value,
            'reviewed_by' => $teacher->id,
        ]);

        activity()
            ->causedBy($teacher)
            ->performedOn($answer)
            ->useLog('AI')
            ->withProperties([
                'ai_score' => $answer->ai_score,
                'teacher_score' => $newScore,
                'delta' => $newScore - (int) ($answer->ai_score ?? 0),
            ])
            ->log('override');
    }
}
