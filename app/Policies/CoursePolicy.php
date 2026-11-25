<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Course $course): bool
    {
        return $user->hasRole('admin')
            || $user->id === $course->teacher_id
            || $course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('teacher') || $user->hasRole('admin');
    }

    public function assignTeacher(User $user, int $teacherId): bool
    {
        return ($user->hasRole('admin') && $user->id === $teacherId)
            || User::role('teacher')->whereKey($teacherId)->exists();
    }

    public function update(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function manageEnrollment(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function viewAnalytics(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function participateAsStudent(User $user, Course $course): bool
    {
        return $user->hasRole('admin')
            || $course->students()->where('users.id', $user->id)->exists();
    }

    public function complete(User $user, Course $course, int $studentId): bool
    {
        $canActForStudent = $user->hasRole('admin')
            || ($user->hasRole('teacher') && $user->id === $course->teacher_id)
            || ($user->hasRole('student') && $user->id === $studentId);

        return $canActForStudent && $course->students()->whereKey($studentId)->exists();
    }

    public function join(User $user, Course $course): bool
    {
        return $user->hasRole('student') && $course->enrollment_mode->value !== 'code_only';
    }
}
