<?php

namespace App\Policies;

use App\Models\Resource;
use App\Models\User;

class ResourcePolicy
{
    protected function getCourse(Resource $resource)
    {
        if ($resource->module) {
            return $resource->module->course;
        }

        if ($resource->lesson) {
            return $resource->lesson->module->course;
        }

        return null;
    }

    public function view(User $user, Resource $resource): bool
    {
        $course = $this->getCourse($resource);
        if (! $course) {
            return false;
        }

        if ($user->hasRole('admin') || $user->id === $course->teacher_id) {
            return true;
        }

        $moduleVisible = $resource->module ? $resource->module->is_visible : ($resource->lesson ? $resource->lesson->module->is_visible : false);
        $lessonVisible = $resource->lesson ? ($resource->lesson->is_visible && $resource->lesson->status === 'published') : true;

        return $resource->is_visible
            && $resource->status === 'published'
            && $moduleVisible
            && $lessonVisible
            && $course->students()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Resource $resource): bool
    {
        $course = $this->getCourse($resource);

        return $course && ($user->hasRole('admin') || $user->id === $course->teacher_id);
    }

    public function update(User $user, Resource $resource): bool
    {
        $course = $this->getCourse($resource);

        return $course && ($user->hasRole('admin') || $user->id === $course->teacher_id);
    }

    public function delete(User $user, Resource $resource): bool
    {
        $course = $this->getCourse($resource);

        return $course && ($user->hasRole('admin') || $user->id === $course->teacher_id);
    }
}
