<?php

namespace App\Policies;

use App\Enums\CourseEnrollmentMode;
use App\Enums\CourseVisibility;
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
            || $course->hasActiveEnrollment($user);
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
            || $course->hasActiveEnrollment($user);
    }

    public function complete(User $user, Course $course, int $studentId): bool
    {
        $canActForStudent = $user->hasRole('admin')
            || ($user->hasRole('teacher') && $user->id === $course->teacher_id)
            || ($user->hasRole('student') && $user->id === $studentId);

        // A retry may read an already-issued completion after the enrollment becomes completed.
        return $canActForStudent && ($course->hasActiveEnrollment($studentId)
            || $course->completions()->where('student_id', $studentId)->exists());
    }

    public function join(User $user, Course $course): bool
    {
        return $user->hasRole('student')
            && $course->status === 'published'
            && $course->visibility === CourseVisibility::PUBLIC
            && $course->enrollment_mode !== CourseEnrollmentMode::CODE_ONLY;
    }
}
