<?php

namespace App\Policies;

use App\Models\AssignmentSubmissionFile;
use App\Models\User;

class SubmissionFilePolicy
{
    public function download(User $user, AssignmentSubmissionFile $file): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $submission = $file->version->submission;
        $assignment = $submission->assignment;

        // Teacher of the course
        if ($user->hasRole('teacher') && $assignment->teacher_id === $user->id) {
            return true;
        }

        // Student owner of the submission
        if ($submission->student_id === $user->id) {
            return true;
        }

        // Group member if group assignment
        if ($submission->group_id && $submission->group) {
            return $submission->group->members()->where('users.id', $user->id)->exists();
        }

        return false;
    }
}
