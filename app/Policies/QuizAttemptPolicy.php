<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\User;

class QuizAttemptPolicy
{
    public function view(User $user, QuizAttempt $attempt): bool
    {
        return $user->hasRole('admin')
            || $user->id === $attempt->quiz->teacher_id
            || $user->id === $attempt->student_id;
    }

    public function update(User $user, QuizAttempt $attempt): bool
    {
        return $this->submit($user, $attempt) && $attempt->status === 'in_progress';
    }

    public function submit(User $user, QuizAttempt $attempt): bool
    {
        return $user->id === $attempt->student_id && $attempt->quiz->course->hasActiveEnrollment($user);
    }

    public function saveAnswer(User $user, QuizAttempt $attempt, Question $question): bool
    {
        return $this->update($user, $attempt)
            && $attempt->quiz->questions()->whereKey($question->id)->exists();
    }

    public function grade(User $user, QuizAttempt $attempt): bool
    {
        return $user->hasRole('admin') || $user->id === $attempt->quiz->teacher_id;
    }
}
