<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user, Course $course): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('teacher') && $course->teacher_id === $user->id) {
            return true;
        }

        return $course->students()->where('users.id', $user->id)->exists();
    }

    public function view(User $user, Group $group): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('teacher') && $group->course->teacher_id === $user->id) {
            return true;
        }

        return $group->members()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $course->teacher_id === $user->id);
    }

    public function update(User $user, Group $group): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $group->course->teacher_id === $user->id);
    }

    public function delete(User $user, Group $group): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $group->course->teacher_id === $user->id);
    }
}
