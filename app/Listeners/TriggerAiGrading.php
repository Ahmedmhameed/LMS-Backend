<?php

namespace App\Listeners;

use App\Events\AnswerSubmitted;
use App\Jobs\GradeAnswerJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class TriggerAiGrading implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(AnswerSubmitted $event): void
    {
        $answer = $event->answer;
        $question = $answer->question;

        if ($question->type->requiresAiGrading()) {
            GradeAnswerJob::dispatch($answer);
        }
    }
}
