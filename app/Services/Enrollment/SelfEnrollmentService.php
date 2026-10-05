<?php

namespace App\Services\Enrollment;

use App\Models\Course;
use App\Models\CourseEnrollmentCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SelfEnrollmentService
{
    public function generateCode(Course $course, array $validated): CourseEnrollmentCode
    {
        return DB::transaction(function () use ($course, $validated) {
            $codeString = strtoupper($validated['code'] ?? Str::random(8));

            // Deactivate previous active codes
            $course->enrollmentCodes()->where('is_active', true)->update(['is_active' => false]);

            return CourseEnrollmentCode::create([
                'course_id' => $course->id,
                'code' => $codeString,
                'expires_at' => $validated['expires_at'] ?? null,
                'max_uses' => $validated['max_uses'] ?? null,
                'is_active' => true,
            ]);
        });
    }

    public function enrollUser(CourseEnrollmentCode $enrollmentCode, User $user): void
    {
        DB::transaction(function () use ($enrollmentCode, $user) {
            $course = $enrollmentCode->course;

            if ($course->students()->where('users.id', $user->id)->exists()) {
                return; // Already enrolled, safe to return
            }

            $course->students()->attach($user->id, [
                'status' => 'active',
                'enrolled_at' => now(),
            ]);
            $enrollmentCode->increment('uses_count');
        });
    }

    public function joinCourse(Course $course, User $user): void
    {
        DB::transaction(function () use ($course, $user) {
            $pivot = $course->students()->where('users.id', $user->id)->first();
            
            if ($pivot) {
                return; // Already in pivot (pending, active, etc.)
            }

            $status = $course->enrollment_mode->value === 'approval_required' ? 'pending' : 'active';

            try {
                $course->students()->attach($user->id, [
                    'status' => $status,
                    'enrolled_at' => $status === 'active' ? now() : null,
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                // Concurrency safety: if another request attached the user simultaneously,
                // the unique constraint (course_id, user_id) will throw a violation.
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
            }
        });
    }
}
