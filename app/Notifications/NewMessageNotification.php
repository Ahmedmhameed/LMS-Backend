<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Message $message
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $sender = $this->message->sender;
        $conversation = $this->message->conversation;

        return [
            'type' => 'new_message',
            'title' => 'New Direct Message',
            'message' => "New message from {$sender->name}.",
            'url' => "/conversations/{$conversation->id}",
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'message_id' => $this->message->id,
        ];
    }
}
