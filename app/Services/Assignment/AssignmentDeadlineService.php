<?php

namespace App\Services\Assignment;

use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Models\Group;
use App\Models\User;
use Carbon\Carbon;

class AssignmentDeadlineService
{
    /**
     * Resolve the effective due date for a student (or group) on an assignment.
     */
    public function getEffectiveDueDate(Assignment $assignment, ?User $student = null, ?Group $group = null): ?Carbon
    {
        if (! $assignment->due_at) {
            return null;
        }

        // Auto-resolve student group within course if not explicitly passed
        if (! $group && $student && $assignment->is_group_assignment) {
            $group = $student->groups()->where('course_id', $assignment->course_id)->first();
        }

        $effectiveDue = $assignment->due_at->copy();

        // Check extension for group if assignment is a group assignment
        if ($group) {
            if ($assignment->relationLoaded('extensions')) {
                $groupExt = $assignment->extensions
                    ->where('group_id', $group->id)
                    ->sortByDesc('extended_due_at')
                    ->first();
            } else {
                $groupExt = AssignmentExtension::where('assignment_id', $assignment->id)
                    ->where('group_id', $group->id)
                    ->orderByDesc('extended_due_at')
                    ->first();
            }

            if ($groupExt && $groupExt->extended_due_at->gt($effectiveDue)) {
                $effectiveDue = $groupExt->extended_due_at->copy();
            }
        }

        // Check individual student extension
        if ($student) {
            if ($assignment->relationLoaded('extensions')) {
                $studentExt = $assignment->extensions
                    ->where('student_id', $student->id)
                    ->sortByDesc('extended_due_at')
                    ->first();
            } else {
                $studentExt = AssignmentExtension::where('assignment_id', $assignment->id)
                    ->where('student_id', $student->id)
                    ->orderByDesc('extended_due_at')
                    ->first();
            }

            if ($studentExt && $studentExt->extended_due_at->gt($effectiveDue)) {
                $effectiveDue = $studentExt->extended_due_at->copy();
            }
        }

        return $effectiveDue;
    }

    /**
     * Evaluate late status and penalty points for a submission timestamp.
     */
    public function evaluateSubmissionTime(Assignment $assignment, Carbon $submittedAt, ?User $student = null, ?Group $group = null): array
    {
        $effectiveDueDate = $this->getEffectiveDueDate($assignment, $student, $group);

        if (! $effectiveDueDate) {
            return [
                'is_late' => false,
                'late_duration_minutes' => 0,
                'in_grace_period' => false,
                'penalty_points' => 0.0,
                'is_allowed' => true,
                'effective_due_at' => null,
            ];
        }

        if ($submittedAt->lte($effectiveDueDate)) {
            return [
                'is_late' => false,
                'late_duration_minutes' => 0,
                'in_grace_period' => false,
                'penalty_points' => 0.0,
                'is_allowed' => true,
                'effective_due_at' => $effectiveDueDate->toIso8601String(),
            ];
        }

        $diffInMinutes = (int) ceil($effectiveDueDate->diffInMinutes($submittedAt));
        $graceMinutes = $assignment->grace_period_minutes ?? 0;

        // Grace period check
        if ($diffInMinutes <= $graceMinutes) {
            return [
                'is_late' => false,
                'late_duration_minutes' => $diffInMinutes,
                'in_grace_period' => true,
                'penalty_points' => 0.0,
                'is_allowed' => true,
                'effective_due_at' => $effectiveDueDate->toIso8601String(),
            ];
        }

        // Check if late submissions are allowed
        if (! $assignment->allow_late) {
            return [
                'is_late' => true,
                'late_duration_minutes' => $diffInMinutes,
                'in_grace_period' => false,
                'penalty_points' => 0.0,
                'is_allowed' => false,
                'rejection_reason' => 'Late submissions are disabled for this assignment.',
                'effective_due_at' => $effectiveDueDate->toIso8601String(),
            ];
        }

        // Check maximum late duration limit
        if ($assignment->maximum_late_minutes && $diffInMinutes > $assignment->maximum_late_minutes) {
            return [
                'is_late' => true,
                'late_duration_minutes' => $diffInMinutes,
                'in_grace_period' => false,
                'penalty_points' => 0.0,
                'is_allowed' => false,
                'rejection_reason' => "Submission exceeds maximum allowed late duration of {$assignment->maximum_late_minutes} minutes.",
                'effective_due_at' => $effectiveDueDate->toIso8601String(),
            ];
        }

        // Calculate penalty points
        $penaltyPoints = 0.0;
        $penaltyType = $assignment->late_penalty_type ?? 'none';
        $penaltyVal = (float) ($assignment->late_penalty_value ?? 0);
        $periodMinutes = max(1, $assignment->penalty_period_minutes ?? 1440);

        if ($penaltyType !== 'none' && $penaltyVal > 0) {
            $effectiveLateMinutes = $diffInMinutes - $graceMinutes;
            $periods = (int) ceil($effectiveLateMinutes / $periodMinutes);

            if ($penaltyType === 'fixed_points_per_period') {
                $penaltyPoints = $periods * $penaltyVal;
            } elseif ($penaltyType === 'percentage_per_period') {
                // Calculate percentage relative to 100 base or assignment max points
                $penaltyPoints = ($periods * $penaltyVal);
            }
        }

        return [
            'is_late' => true,
            'late_duration_minutes' => $diffInMinutes,
            'in_grace_period' => false,
            'penalty_points' => round($penaltyPoints, 2),
            'is_allowed' => true,
            'effective_due_at' => $effectiveDueDate->toIso8601String(),
        ];
    }
}
