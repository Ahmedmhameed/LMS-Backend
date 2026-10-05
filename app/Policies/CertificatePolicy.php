<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function view(User $user, Certificate $certificate): bool
    {
        $course = $certificate->course;

        return $user->hasRole('admin')
            || $user->id === $certificate->student_id
            || ($course && $user->id === $course->teacher_id);
    }

    public function download(User $user, Certificate $certificate): bool
    {
        return $this->view($user, $certificate);
    }

    public function revoke(User $user, Certificate $certificate): bool
    {
        $course = $certificate->course;

        return $user->hasRole('admin')
            || ($course && $user->id === $course->teacher_id);
    }
}
