<?php

namespace App\Policies;

use App\Models\AiQuestionDraft;
use App\Models\User;

class AiQuestionDraftPolicy
{
    public const VIEW = 'view';

    public const REVIEW = 'review';

    public const APPROVE = 'approve';

    public const REJECT = 'reject';

    public function view(User $user, AiQuestionDraft $draft): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (! $draft->topic || ! $draft->topic->course) {
            return false;
        }

        return $user->id === $draft->topic->course->teacher_id;
    }

    public function review(User $user, AiQuestionDraft $draft): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (! $draft->topic || ! $draft->topic->course) {
            return false;
        }

        return $user->id === $draft->topic->course->teacher_id;
    }

    public function approve(User $user, AiQuestionDraft $draft): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (! $draft->topic || ! $draft->topic->course) {
            return false;
        }

        return $user->id === $draft->topic->course->teacher_id;
    }

    public function reject(User $user, AiQuestionDraft $draft): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (! $draft->topic || ! $draft->topic->course) {
            return false;
        }

        return $user->id === $draft->topic->course->teacher_id;
    }
}
