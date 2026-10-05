<?php

namespace App\Enums;

enum AiDraftReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
