<?php

namespace App\Services\Enrollment;

use App\Models\Course;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function enroll(Course $course, User $student, string $status = 'active'): void
    {
        $pivot = $course->students()->where('users.id', $student->id)->first();

        if ($pivot) {
            // If already enrolled, update status if pending or suspended
            $course->students()->updateExistingPivot($student->id, [
                'status' => $status,
                'enrolled_at' => now(),
            ]);
            return;
        }

        $course->students()->attach($student->id, [
            'status' => $status,
            'enrolled_at' => now(),
        ]);
    }

    public function updateStatus(Course $course, User $student, string $newStatus): void
    {
        $allowed = ['pending', 'active', 'suspended', 'cancelled', 'completed'];
        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Invalid enrollment status '{$newStatus}'."],
            ]);
        }

        $pivot = $course->students()->where('users.id', $student->id)->first();
        if (! $pivot) {
            throw ValidationException::withMessages([
                'user_id' => ['Student is not enrolled in this course.'],
            ]);
        }

        $updateData = ['status' => $newStatus];
        if ($newStatus === 'completed') {
            $updateData['completed_at'] = now();
        }

        $course->students()->updateExistingPivot($student->id, $updateData);
    }

    public function unenroll(Course $course, User $student): void
    {
        $course->students()->detach($student->id);
    }
}
