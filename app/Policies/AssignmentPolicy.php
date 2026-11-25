<?php

namespace App\Policies;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use App\Services\Assignment\AssignmentDeadlineService;

class AssignmentPolicy
{
    public function view(User $user, Assignment $assignment): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->id === $assignment->teacher_id) {
            return true;
        }

        if ($assignment->status === AssignmentStatus::Published
            && $assignment->course->students()->where('users.id', $user->id)->exists()) {
            return true;
        }

        return false;
    }

    public function create(User $user, Course $course): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $user->id === $course->teacher_id);
    }

    public function submitAttempt(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('student')
            && $assignment->status === AssignmentStatus::Published
            && $assignment->course->students()->where('users.id', $user->id)->exists();
    }

    public function viewAllForAssignment(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('admin') || $user->id === $assignment->teacher_id;
    }

    public function update(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('admin') || $user->id === $assignment->teacher_id;
    }

    public function publish(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('admin') || $user->id === $assignment->teacher_id;
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        if (! $user->hasRole('admin') && $user->id !== $assignment->teacher_id) {
            return false;
        }

        return $assignment->status === AssignmentStatus::Draft;
    }

    public function createSubmission(User $user, Assignment $assignment): bool
    {
        $isEnrolled = $assignment->course
            ->students()
            ->where('users.id', $user->id)
            ->exists();

        if (! $isEnrolled) {
            return false;
        }

        if ($assignment->status !== AssignmentStatus::Published) {
            return false;
        }

        $deadlineService = app(AssignmentDeadlineService::class);
        $eval = $deadlineService->evaluateSubmissionTime($assignment, now(), $user);

        return $eval['is_allowed'];
    }
}
