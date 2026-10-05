<?php

namespace App\Notifications;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GradesReleasedNotification extends Notification
{
    use Queueable;

    public function __construct(public Submission $submission) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $assignment = $this->submission->assignment;

        return [
            'type' => 'grades_released',
            'title' => 'Grades Released',
            'message' => "Your grades for {$assignment->title} have been released.",
            'url' => "/submissions/{$this->submission->id}/results",
            'submission_id' => $this->submission->id,
            'assignment_id' => $this->submission->assignment_id,
        ];
    }
}
