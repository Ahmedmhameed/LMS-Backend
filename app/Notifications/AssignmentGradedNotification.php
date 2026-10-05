<?php

namespace App\Notifications;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AssignmentGradedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Submission $submission
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $assignment = $this->submission->assignment;

        return [
            'type' => 'assignment_graded',
            'title' => 'Grade & Feedback Released',
            'message' => "Your grade and feedback for '{$assignment->title}' are now available.",
            'url' => "/submissions/{$this->submission->id}/results",
            'assignment_id' => $assignment->id,
            'submission_id' => $this->submission->id,
            'total_score' => $this->submission->total_score,
        ];
    }
}
