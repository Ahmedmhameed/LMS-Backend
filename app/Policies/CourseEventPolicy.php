<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\CourseEvent;
use App\Models\User;

class CourseEventPolicy
{
    public function view(User $user, CourseEvent $event): bool
    {
        $course = $event->course;
        if ($user->hasRole('admin')) return true;
        if ($user->hasRole('teacher') && $course->teacher_id === $user->id) return true;

        return $course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Course $course): bool
    {
        if ($user->hasRole('admin')) return true;

        return $user->hasRole('teacher') && $course->teacher_id === $user->id;
    }

    public function update(User $user, CourseEvent $event): bool
    {
        return $this->create($user, $event->course);
    }

    public function delete(User $user, CourseEvent $event): bool
    {
        return $this->create($user, $event->course);
    }
}
