<?php

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewAnnouncementNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Announcement $announcement
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_announcement',
            'title' => 'New Announcement',
            'message' => "New announcement in {$this->announcement->course->name}: {$this->announcement->title}",
            'url' => "/courses/{$this->announcement->course_id}",
            'announcement_id' => $this->announcement->id,
            'course_id' => $this->announcement->course_id,
        ];
    }
}
