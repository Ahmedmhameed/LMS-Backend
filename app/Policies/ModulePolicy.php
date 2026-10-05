<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Module;
use App\Models\User;

class ModulePolicy
{
    public function viewAny(User $user, Course $course): bool
    {
        return $user->hasRole('admin')
            || $user->id === $course->teacher_id
            || $course->students()->where('users.id', $user->id)->exists();
    }

    public function view(User $user, Module $module): bool
    {
        $course = $module->course;

        if ($user->hasRole('admin') || $user->id === $course->teacher_id) {
            return true;
        }

        return $module->is_visible && $course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function update(User $user, Module $module): bool
    {
        return $user->hasRole('admin') || $user->id === $module->course->teacher_id;
    }

    public function delete(User $user, Module $module): bool
    {
        return $user->hasRole('admin') || $user->id === $module->course->teacher_id;
    }
}
