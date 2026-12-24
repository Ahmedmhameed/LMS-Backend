<?php

namespace App\Policies;

use App\Enums\AssignmentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SubmissionPolicy
{
    public function view(User $user, Submission $submission, bool $allowLiveGroupFallback = true): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->id === $submission->student_id) {
            return true;
        }

        if ($this->isGroupMember($user, $submission, $allowLiveGroupFallback)) {
            return true;
        }

        if ($user->id === $submission->assignment->teacher_id) {
            return true;
        }

        return false;
    }

    public function viewReleasedResult(User $user, Submission $submission): Response
    {
        if ($this->review($user, $submission)) {
            return Response::allow();
        }

        return $submission->status === SubmissionStatus::Released && $this->view($user, $submission)
            ? Response::allow()
            : Response::deny('Results have not been released yet.');
    }

    public function create(User $user, Submission $submission): bool
    {
        $isEnrolled = $submission->assignment->course
            ->hasActiveEnrollment($user);

        if (! $isEnrolled) {
            return false;
        }

        if ($submission->assignment->status !== AssignmentStatus::Published) {
            return false;
        }

        $deadlineService = app(\App\Services\Assignment\AssignmentDeadlineService::class);
        $eval = $deadlineService->evaluateSubmissionTime($submission->assignment, now(), $user, $submission->group);

        return $eval['is_allowed'];
    }

    public function submit(User $user, Submission $submission): bool
    {
        $isMember = ($user->id === $submission->student_id) || $this->isGroupMember($user, $submission);
        if (! $isMember || ! $submission->assignment->course->hasActiveEnrollment($user)) {
            return false;
        }

        if ($submission->assignment->status !== AssignmentStatus::Published) {
            return false;
        }

        $deadlineService = app(\App\Services\Assignment\AssignmentDeadlineService::class);
        $eval = $deadlineService->evaluateSubmissionTime($submission->assignment, now(), $user, $submission->group);

        if (! $eval['is_allowed']) {
            return false;
        }

        return $submission->status === SubmissionStatus::InProgress;
    }

    protected function isGroupMember(User $user, Submission $submission, bool $allowLiveGroupFallback = true): bool
    {
        if (! $submission->assignment->is_group_assignment && ! $submission->group_id) {
            return false;
        }

        $snapshot = $submission->group_members_snapshot;
        if (is_array($snapshot) && isset($snapshot['member_ids']) && is_array($snapshot['member_ids'])) {
            return in_array($user->id, $snapshot['member_ids']);
        }

        if ($allowLiveGroupFallback && $submission->group) {
            return $submission->group->members()->where('users.id', $user->id)->exists();
        }

        return false;
    }

    public function viewAllForAssignment(User $user, $assignment): bool
    {
        return $user->hasRole('admin') || $user->id === $assignment->teacher_id;
    }

    public function review(User $user, Submission $submission): bool
    {
        return $user->hasRole('admin') || $user->id === $submission->assignment->teacher_id;
    }

    public function release(User $user, Submission $submission): bool
    {
        return $user->hasRole('admin')
            || $user->id === $submission->assignment->teacher_id
            || $user->id === $submission->assignment->course->teacher_id;
    }
}

