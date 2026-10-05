<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\User;

class AnnouncementPolicy
{
    public function viewAny(User $user, Course $course): bool
    {
        if ($user->hasRole('admin')) return true;
        if ($user->hasRole('teacher') && $course->teacher_id === $user->id) return true;

        return $course->students()->where('users.id', $user->id)->exists();
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->viewAny($user, $announcement->course);
    }

    public function create(User $user, Course $course): bool
    {
        if ($user->hasRole('admin')) return true;

        return $user->hasRole('teacher') && $course->teacher_id === $user->id;
    }

    public function update(User $user, Announcement $announcement): bool
    {
        if ($user->hasRole('admin')) return true;

        return $user->hasRole('teacher') && $announcement->course->teacher_id === $user->id;
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
