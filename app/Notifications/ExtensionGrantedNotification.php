<?php

namespace App\Notifications;

use App\Models\AssignmentExtension;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExtensionGrantedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public AssignmentExtension $extension
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $assignment = $this->extension->assignment;
        $dueStr = $this->extension->extended_due_at->toFormattedDateString();

        return [
            'type' => 'extension_granted',
            'title' => 'Deadline Extension Granted',
            'message' => "You have been granted a deadline extension for '{$assignment->title}' until {$dueStr}.",
            'url' => "/assignments/{$assignment->id}",
            'assignment_id' => $assignment->id,
            'extension_id' => $this->extension->id,
            'extended_due_at' => $this->extension->extended_due_at->toIso8601String(),
        ];
    }
}
