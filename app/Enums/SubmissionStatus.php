<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Graded = 'graded';
    case Released = 'released';
}
