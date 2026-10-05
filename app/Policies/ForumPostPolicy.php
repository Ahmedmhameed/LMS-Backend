<?php

namespace App\Policies;

use App\Models\ForumPost;
use App\Models\User;

class ForumPostPolicy
{
    public function update(User $user, ForumPost $post): bool
    {
        if ($user->hasRole('admin')) return true;

        $course = $post->thread->forum->course;
        if ($user->hasRole('teacher') && $course->teacher_id === $user->id) return true;

        return $post->author_id === $user->id;
    }

    public function delete(User $user, ForumPost $post): bool
    {
        return $this->update($user, $post);
    }
}
