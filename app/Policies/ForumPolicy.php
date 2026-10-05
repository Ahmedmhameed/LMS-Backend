<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Forum;
use App\Models\User;

class ForumPolicy
{
    public function viewAny(User $user, Course $course): bool
    {
        if ($user->hasRole('admin')) return true;
        if ($user->hasRole('teacher') && $course->teacher_id === $user->id) return true;

        return $course->students()->where('users.id', $user->id)->exists();
    }

    public function view(User $user, Forum $forum): bool
    {
        return $this->viewAny($user, $forum->course);
    }

    public function create(User $user, Course $course): bool
    {
        if ($user->hasRole('admin')) return true;

        return $user->hasRole('teacher') && $course->teacher_id === $user->id;
    }

    public function update(User $user, Forum $forum): bool
    {
        return $this->create($user, $forum->course);
    }

    public function delete(User $user, Forum $forum): bool
    {
        return $this->create($user, $forum->course);
    }
}
