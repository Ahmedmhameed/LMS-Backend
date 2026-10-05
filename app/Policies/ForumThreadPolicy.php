<?php

namespace App\Policies;

use App\Models\Forum;
use App\Models\ForumThread;
use App\Models\User;

class ForumThreadPolicy
{
    public function view(User $user, ForumThread $thread): bool
    {
        $course = $thread->forum->course;
        if ($user->hasRole('admin')) return true;
        if ($user->hasRole('teacher') && $course->teacher_id === $user->id) return true;

        return $course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Forum $forum): bool
    {
        $course = $forum->course;
        if ($user->hasRole('admin')) return true;
        if ($user->hasRole('teacher') && $course->teacher_id === $user->id) return true;

        return $course->students()->where('users.id', $user->id)->exists();
    }

    public function reply(User $user, ForumThread $thread): bool
    {
        if ($thread->is_locked) {
            return false;
        }

        return $this->view($user, $thread);
    }

    public function update(User $user, ForumThread $thread): bool
    {
        if ($user->hasRole('admin')) return true;
        if ($user->hasRole('teacher') && $thread->forum->course->teacher_id === $user->id) return true;

        return $thread->author_id === $user->id;
    }

    public function delete(User $user, ForumThread $thread): bool
    {
        return $this->update($user, $thread);
    }

    public function moderate(User $user, ForumThread $thread): bool
    {
        if ($user->hasRole('admin')) return true;

        return $user->hasRole('teacher') && $thread->forum->course->teacher_id === $user->id;
    }
}
