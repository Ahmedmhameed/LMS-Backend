<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Topic;
use App\Models\User;

class TopicPolicy
{
    public function view(User $user, Topic $topic): bool
    {
        return $user->hasRole('admin')
            || $user->id === $topic->course->teacher_id
            || $topic->course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || $user->id === $course->teacher_id;
    }

    public function update(User $user, Topic $topic): bool
    {
        return $user->hasRole('admin') || $user->id === $topic->course->teacher_id;
    }

    public function delete(User $user, Topic $topic): bool
    {
        return $user->hasRole('admin') || $user->id === $topic->course->teacher_id;
    }

    public function importQuestions(User $user, Topic $topic): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $user->id === $topic->course->teacher_id);
    }

    public function uploadCurriculum(User $user, Topic $topic): bool
    {
        return $user->hasRole('admin') || $user->id === $topic->course->teacher_id;
    }

    public function requestAiGeneration(User $user, Topic $topic): bool
    {
        return $user->hasRole('admin') || $user->id === $topic->course->teacher_id;
    }
}
