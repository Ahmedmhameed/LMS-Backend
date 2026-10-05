<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\Topic;
use App\Models\User;

class QuestionPolicy
{
    public function view(User $user, Question $question): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->id === $question->topic->course->teacher_id) {
            return true;
        }

        return false;
    }

    public function create(User $user, Topic $topic): bool
    {
        return $user->hasRole('admin') || $user->id === $topic->course->teacher_id;
    }

    public function update(User $user, Question $question): bool
    {
        return $user->hasRole('admin') || $user->id === $question->topic->course->teacher_id;
    }

    public function delete(User $user, Question $question): bool
    {
        if (! $user->hasRole('admin') && $user->id !== $question->topic->course->teacher_id) {
            return false;
        }

        return $question->assignments()->where('status', 'published')->doesntExist();
    }

    public function approve(User $user, Question $question): bool
    {
        return $user->hasRole('admin') || $user->id === $question->topic->course->teacher_id;
    }
}
