<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;

class LessonPolicy
{
    public function viewAny(User $user, Module $module): bool
    {
        $course = $module->course;

        return $user->hasRole('admin')
            || $user->id === $course->teacher_id
            || $course->students()->where('users.id', $user->id)->exists();
    }

    public function view(User $user, Lesson $lesson): bool
    {
        $module = $lesson->module;
        $course = $module->course;

        if ($user->hasRole('admin') || $user->id === $course->teacher_id) {
            return true;
        }

        return $lesson->is_visible
            && $lesson->status === 'published'
            && $module->is_visible
            && $module->status === 'published'
            && $course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Module $module): bool
    {
        $course = $module->course;

        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function update(User $user, Lesson $lesson): bool
    {
        return $user->hasRole('admin') || $user->id === $lesson->module->course->teacher_id;
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return $user->hasRole('admin') || $user->id === $lesson->module->course->teacher_id;
    }

    public function publish(User $user, Lesson $lesson): bool
    {
        return $user->hasRole('admin') || $user->id === $lesson->module->course->teacher_id;
    }
}
