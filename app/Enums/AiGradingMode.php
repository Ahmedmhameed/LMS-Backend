<?php

namespace App\Enums;

enum AiGradingMode: string
{
    case ReviewRequired = 'review_required';
    case AutoRelease = 'auto_release';
}
