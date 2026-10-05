<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentionNotification extends Notification
{
    use Queueable;

    public function __construct(
        public User $mentionedBy,
        public string $contextType,
        public string $contextTitle,
        public string $url,
        public ?int $contextId = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'mention',
            'title' => 'You were mentioned',
            'message' => "{$this->mentionedBy->name} mentioned you in {$this->contextType} '{$this->contextTitle}'.",
            'url' => $this->url,
            'mentioned_by_id' => $this->mentionedBy->id,
            'context_type' => $this->contextType,
            'context_id' => $this->contextId,
        ];
    }
}
