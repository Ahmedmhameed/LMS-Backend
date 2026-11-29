<?php

namespace App\Policies;

use App\Models\AssignmentSubmissionFile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class SubmissionFilePolicy
{
    public function download(User $user, AssignmentSubmissionFile $file): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $submission = $file->version->submission;
        $assignment = $submission->assignment;

        if ($user->hasRole('teacher') && in_array($user->id, [$assignment->teacher_id, $assignment->course->teacher_id], true)) {
            return true;
        }

        return $user->hasRole('student')
            && $assignment->course->hasActiveEnrollment($user)
            && Gate::forUser($user)->allows('view', [$submission, false]);
    }
}
