<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Rubric;
use App\Models\User;

class RubricPolicy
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

    public function view(User $user, Rubric $rubric): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('teacher') && $rubric->course->teacher_id === $user->id) {
            return true;
        }

        return $rubric->course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $course->teacher_id === $user->id);
    }

    public function update(User $user, Rubric $rubric): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $rubric->course->teacher_id === $user->id);
    }

    public function delete(User $user, Rubric $rubric): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $rubric->course->teacher_id === $user->id);
    }
}
