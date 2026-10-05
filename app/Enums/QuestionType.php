<?php

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'mcq';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';
    case Essay = 'essay';

    public function requiresAiGrading(): bool
    {
        return in_array($this, [self::ShortAnswer, self::Essay]);
    }

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Multiple Choice',
            self::TrueFalse => 'True / False',
            self::ShortAnswer => 'Short Answer',
            self::Essay => 'Essay',
        };
    }
}
