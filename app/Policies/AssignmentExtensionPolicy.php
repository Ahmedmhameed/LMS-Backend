<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Models\User;

class AssignmentExtensionPolicy
{
    public function viewAny(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $assignment->teacher_id === $user->id);
    }

    public function create(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $assignment->teacher_id === $user->id);
    }

    public function update(User $user, AssignmentExtension $extension): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $extension->assignment->teacher_id === $user->id);
    }

    public function delete(User $user, AssignmentExtension $extension): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('teacher') && $extension->assignment->teacher_id === $user->id);
    }
}
