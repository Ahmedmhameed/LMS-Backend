<?php

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\Module;
use Illuminate\Support\Facades\DB;

class CourseStructureService
{
    public function reorderModules(Course $course, array $moduleIds): void
    {
        DB::transaction(function () use ($course, $moduleIds) {
            $count = Module::where('course_id', $course->id)
                ->whereIn('id', $moduleIds)
                ->count();

            if ($count !== count($moduleIds)) {
                abort(422, 'Invalid module IDs provided for this course.');
            }

            foreach ($moduleIds as $index => $id) {
                Module::where('id', $id)->where('course_id', $course->id)->update(['order' => $index]);
            }
        });
    }

    public function reorderLessons(Module $module, array $lessonIds): void
    {
        DB::transaction(function () use ($module, $lessonIds) {
            $count = \App\Models\Lesson::where('module_id', $module->id)
                ->whereIn('id', $lessonIds)
                ->count();

            if ($count !== count($lessonIds)) {
                abort(422, 'Invalid lesson IDs provided for this module.');
            }

            foreach ($lessonIds as $index => $id) {
                \App\Models\Lesson::where('id', $id)->where('module_id', $module->id)->update(['order' => $index]);
            }
        });
    }
}
