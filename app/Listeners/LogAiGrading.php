<?php

namespace App\Listeners;

use App\Events\AiQuestionDraftReviewed;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class LogAiGrading implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(AiQuestionDraftReviewed $event): void
    {
        $draft = $event->draft;

        $logger = activity()
            ->performedOn($draft)
            ->useLogName('CONTENT')
            ->withProperties([
                'topic_id' => $draft->topic_id,
                'review_status' => $draft->review_status,
            ]);

        if ($draft->reviewed_by) {
            $logger->causedBy(User::find($draft->reviewed_by));
        }

        $logger->log('ai_question_draft_reviewed');
    }
}
