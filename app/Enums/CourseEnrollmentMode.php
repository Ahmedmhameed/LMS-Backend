<?php

namespace App\Enums;

enum CourseEnrollmentMode: string
{
    case AUTO_ACCEPT = 'auto_accept';
    case APPROVAL_REQUIRED = 'approval_required';
    case CODE_ONLY = 'code_only';
}
