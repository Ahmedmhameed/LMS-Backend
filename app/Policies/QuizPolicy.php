<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    public function viewAny(User $user, Course $course): bool
    {
        return $user->hasRole('admin')
            || $user->id === $course->teacher_id
            || $course->students()->where('users.id', $user->id)->exists();
    }

    public function view(User $user, Quiz $quiz): bool
    {
        $course = $quiz->course;

        if ($user->hasRole('admin') || $user->id === $course->teacher_id) {
            return true;
        }

        return $quiz->status === 'published' && $course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $user->hasRole('admin') || $user->id === $quiz->teacher_id;
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $user->hasRole('admin') || $user->id === $quiz->teacher_id;
    }
}
