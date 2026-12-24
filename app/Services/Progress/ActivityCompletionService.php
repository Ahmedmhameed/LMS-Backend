<?php

namespace App\Services\Progress;

use App\Models\ActivityCompletion;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityCompletionService
{
    public function markCompleted(User $student, Model $completable, bool $isManual = false): ActivityCompletion
    {
        $courseId = match (get_class($completable)) {
            Lesson::class => $completable->module->course_id,
            Resource::class => $completable->module_id ? $completable->module->course_id : ($completable->lesson ? $completable->lesson->module->course_id : null),
            Module::class => $completable->course_id,
            Assignment::class => $completable->course_id,
            Quiz::class => $completable->course_id,
            default => null,
        };

        if (! $courseId) {
            abort(422, 'Cannot record completion for invalid activity target.');
        }

        return ActivityCompletion::updateOrCreate(
            [
                'student_id' => $student->id,
                'completable_type' => get_class($completable),
                'completable_id' => $completable->id,
            ],
            [
                'course_id' => $courseId,
                'status' => 'completed',
                'completed_at' => now(),
                'is_manual' => $isManual,
            ]
        );
    }

    public function toggleManualCompletion(User $student, Model $completable): ActivityCompletion
    {
        $existing = ActivityCompletion::where('student_id', $student->id)
            ->where('completable_type', get_class($completable))
            ->where('completable_id', $completable->id)
            ->first();

        if ($existing && $existing->status === 'completed') {
            $existing->update([
                'status' => 'not_started',
                'completed_at' => null,
                'is_manual' => true,
            ]);

            return $existing;
        }

        return $this->markCompleted($student, $completable, true);
    }

    public function calculateCourseProgress(Course $course, User $student): array
    {
        $modules = $course->modules()->visible()->published()->with(['resources' => fn ($q) => $q->visible()->published(), 'lessons' => fn ($q) => $q->visible()->published()])->get();
        $moduleIds = $modules->pluck('id');
        $requiredResourcesCount = Resource::whereIn('module_id', $moduleIds)
            ->visible()
            ->published()
            ->where('is_required', true)
            ->count();

        $requiredLessonsCount = Lesson::whereIn('module_id', $moduleIds)
            ->visible()
            ->published()
            ->where('is_required', true)
            ->count();

        $assignmentsCount = $course->assignments()->where('status', 'published')->count();
        $quizzesCount = $course->quizzes()->where('status', 'published')->count();

        $totalRequired = $requiredResourcesCount + $requiredLessonsCount + $assignmentsCount + $quizzesCount;

        $completedCount = ActivityCompletion::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('status', 'completed')
            ->count();

        $percent = $totalRequired > 0
            ? round(min(100.0, ($completedCount / $totalRequired) * 100), 1)
            : 0.0;

        $modulesProgress = [];
        foreach ($modules as $module) {
            $modulesProgress[] = array_merge(['module_id' => $module->id, 'title' => $module->title], $this->calculateModuleProgress($module, $student));
        }

        return [
            'completed_count' => $completedCount,
            'required_count' => $totalRequired,
            'progress_percent' => $percent,
            'is_completed' => $totalRequired > 0 && $completedCount >= $totalRequired,
            'modules_progress' => $modulesProgress,
        ];
    }

    public function calculateStudentGlobalProgress(User $student): array
    {
        $courses = $student->enrolledCourses()->wherePivot('status', 'active')->get();
        $totalEnrolled = $courses->count();
        $completedCoursesCount = 0;
        $totalProgressPercent = 0.0;
        $courseProgresses = [];

        foreach ($courses as $course) {
            $cp = $this->calculateCourseProgress($course, $student);
            $totalProgressPercent += $cp['progress_percent'];
            if ($cp['is_completed']) {
                $completedCoursesCount++;
            }

            $courseProgresses[] = [
                'course_id' => $course->id,
                'course_name' => $course->name,
                'progress_percent' => $cp['progress_percent'],
                'is_completed' => $cp['is_completed'],
            ];
        }

        $overallAveragePercent = $totalEnrolled > 0 ? round($totalProgressPercent / $totalEnrolled, 1) : 0.0;

        return [
            'total_enrolled_courses' => $totalEnrolled,
            'completed_courses_count' => $completedCoursesCount,
            'overall_average_percent' => $overallAveragePercent,
            'courses' => $courseProgresses,
        ];
    }

    public function calculateModuleProgress(Module $module, User $student): array
    {
        $resources = $module->resources()->visible()->published()->where('is_required', true)->get();
        $lessons = $module->lessons()->visible()->published()->where('is_required', true)->get();
        $total = $resources->count() + $lessons->count();

        if ($total === 0) {
            return [
                'completed_count' => 0,
                'total_count' => 0,
                'progress_percent' => 100.0,
            ];
        }

        $resourceIds = $resources->pluck('id');
        $lessonIds = $lessons->pluck('id');

        $completedResources = ActivityCompletion::where('student_id', $student->id)
            ->where('completable_type', Resource::class)
            ->whereIn('completable_id', $resourceIds)
            ->where('status', 'completed')
            ->count();

        $completedLessons = ActivityCompletion::where('student_id', $student->id)
            ->where('completable_type', Lesson::class)
            ->whereIn('completable_id', $lessonIds)
            ->where('status', 'completed')
            ->count();

        $completedCount = $completedResources + $completedLessons;

        return [
            'completed_count' => $completedCount,
            'total_count' => $total,
            'progress_percent' => round(($completedCount / $total) * 100, 1),
        ];
    }

    public function getTeacherStudentsProgress(Course $course): array
    {
        $students = $course->students()->get();

        $modules = $course->modules()->visible()->published()->get();
        $moduleIds = $modules->pluck('id');
        $requiredResourcesCount = Resource::whereIn('module_id', $moduleIds)
            ->visible()
            ->published()
            ->where('is_required', true)
            ->count();

        $requiredLessonsCount = Lesson::whereIn('module_id', $moduleIds)
            ->visible()
            ->published()
            ->where('is_required', true)
            ->count();

        $assignmentsCount = $course->assignments()->where('status', 'published')->count();
        $quizzesCount = $course->quizzes()->where('status', 'published')->count();

        $totalRequired = $requiredResourcesCount + $requiredLessonsCount + $assignmentsCount + $quizzesCount;

        $completions = ActivityCompletion::where('course_id', $course->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->where('status', 'completed')
            ->selectRaw('student_id, count(*) as completed_count, max(completed_at) as last_activity_at')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        return $students->map(function (User $student) use ($totalRequired, $completions) {
            $completionData = $completions->get($student->id);
            $completedCount = $completionData ? (int) $completionData->completed_count : 0;
            
            $percent = $totalRequired > 0
                ? round(min(100.0, ($completedCount / $totalRequired) * 100), 1)
                : 0.0;

            return [
                'student_id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'completed_count' => $completedCount,
                'required_count' => $totalRequired,
                'progress_percent' => $percent,
                'is_completed' => $totalRequired > 0 && $completedCount >= $totalRequired,
                'last_activity_at' => $completionData ? $completionData->last_activity_at : null,
            ];
        })->toArray();
    }
}
