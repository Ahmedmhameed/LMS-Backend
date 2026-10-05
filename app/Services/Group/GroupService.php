<?php

namespace App\Services\Group;

use App\Models\Course;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GroupService
{
    public function createGroup(Course $course, string $name, ?string $description = null): Group
    {
        return Group::create([
            'course_id' => $course->id,
            'name' => $name,
            'description' => $description,
        ]);
    }

    public function addMember(Group $group, User $student): void
    {
        // Verify student is enrolled in group's course
        $isEnrolled = $group->course->students()->where('users.id', $student->id)->exists();
        if (! $isEnrolled) {
            throw new \InvalidArgumentException("Student is not enrolled in this course.");
        }

        // Check if student belongs to another group in the same course
        $existingGroup = Group::where('course_id', $group->course_id)
            ->whereHas('members', fn ($q) => $q->where('users.id', $student->id))
            ->first();

        if ($existingGroup && $existingGroup->id !== $group->id) {
            throw new \InvalidArgumentException("Student is already a member of group '{$existingGroup->name}' in this course.");
        }

        $group->members()->syncWithoutDetaching([$student->id]);
    }

    public function removeMember(Group $group, User $student): void
    {
        $group->members()->detach($student->id);
    }
}
