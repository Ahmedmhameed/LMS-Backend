<?php

namespace App\Policies;

use App\Enums\SubmissionStatus;
use App\Models\Answer;
use App\Models\User;

class AnswerPolicy
{
    public function view(User $user, Answer $answer): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $submission = $answer->submission;

        if ($submission->status === SubmissionStatus::Released) {
            if ($user->id === $submission->student_id) {
                return true;
            }

            if ($submission->assignment->is_group_assignment || $submission->group_id) {
                $snapshot = $submission->group_members_snapshot;
                if (is_array($snapshot) && isset($snapshot['member_ids']) && is_array($snapshot['member_ids'])) {
                    if (in_array($user->id, $snapshot['member_ids'])) {
                        return true;
                    }
                } elseif ($submission->group) {
                    if ($submission->group->members()->where('users.id', $user->id)->exists()) {
                        return true;
                    }
                }
            }
        }

        if ($user->id === $submission->assignment->teacher_id) {
            return true;
        }

        return false;
    }

    public function update(User $user, Answer $answer): bool
    {
        return $user->hasRole('admin') || $user->id === $answer->submission->assignment->teacher_id;
    }

    public function review(User $user, Answer $answer): bool
    {
        return $user->hasRole('admin') || $user->id === $answer->submission->assignment->teacher_id;
    }

    public function overrideScore(User $user, Answer $answer): bool
    {
        return $user->hasRole('admin') || $user->id === $answer->submission->assignment->teacher_id;
    }

    public function release(User $user, Answer $answer): bool
    {
        return $user->hasRole('admin') || $user->id === $answer->submission->assignment->teacher_id;
    }
}
