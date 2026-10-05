<?php

namespace App\Enums;

enum GradedBy: string
{
    case System = 'system';
    case Ai = 'ai';
    case Teacher = 'teacher';
}
