<?php

namespace App\Events;

use App\Models\AiQuestionDraft;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AiQuestionDraftReviewed
{
    use Dispatchable, SerializesModels;

    public function __construct(public AiQuestionDraft $draft) {}
}
