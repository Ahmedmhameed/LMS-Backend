<?php

namespace App\Listeners;

use App\Events\AnswerSubmitted;
use App\Notifications\NewSubmissionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyTeacherOfSubmission implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(AnswerSubmitted $event): void
    {
        $submission = $event->answer->submission;
        $assignment = $submission->assignment;

        $assignment->teacher->notify(new NewSubmissionNotification($submission));
    }
}
