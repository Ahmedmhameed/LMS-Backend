<?php

namespace App\Notifications;

use App\Models\ForumPost;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ForumReplyNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ForumPost $post
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $thread = $this->post->thread;
        $author = $this->post->author;

        return [
            'type' => 'forum_reply',
            'title' => 'New Reply to Discussion Thread',
            'message' => "{$author->name} replied to thread '{$thread->title}'.",
            'url' => "/threads/{$thread->id}",
            'thread_id' => $thread->id,
            'post_id' => $this->post->id,
            'author_id' => $author->id,
        ];
    }
}
