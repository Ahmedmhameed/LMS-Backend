<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class ConversationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Conversation $conversation): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $conversation->participants()->where('user_id', $user->id)->exists();
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    public function deleteMessage(User $user, Message $message): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($message->sender_id === $user->id) {
            return true;
        }

        $course = $message->conversation->course;
        if ($course && $user->hasRole('teacher') && $course->teacher_id === $user->id) {
            return true;
        }

        return false;
    }
}
