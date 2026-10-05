<?php

namespace App\Listeners;

use App\Events\GradeReleased;
use App\Notifications\GradesReleasedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyStudentOfGradeRelease implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(GradeReleased $event): void
    {
        $event->submission->student->notify(new GradesReleasedNotification($event->submission));
    }
}
