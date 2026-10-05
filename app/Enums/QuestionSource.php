<?php

namespace App\Enums;

enum QuestionSource: string
{
    case Manual = 'manual';
    case AiGenerated = 'ai_generated';
    case Import = 'import';
}
