<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreLessonRequest;
use App\Http\Controllers\FormRequests\UpdateLessonRequest;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\ActivityLogService;
use App\Services\Content\HtmlSanitizerService;
use App\Services\Progress\ActivityCompletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LessonController extends Controller
{
    public function __construct(
        protected HtmlSanitizerService $htmlSanitizer,
        protected ActivityCompletionService $completionService,
        protected ActivityLogService $activityLogService,
        protected \App\Services\Academic\CourseStructureService $courseStructureService
    ) {}

    public function index(Request $request, Module $module): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Lesson::class, $module]);

        $query = $module->lessons()->with(['resources' => function ($q) use ($request, $module) {
            if (! $request->user()->hasRole('admin') && $request->user()->id !== $module->course->teacher_id) {
                $q->visible()->published();
            }
        }]);

        $user = $request->user();
        if ($user && $user->hasRole('student')) {
            $query->withExists(['completions as is_completed' => function ($q) use ($user) {
                $q->where('student_id', $user->id)->where('status', 'completed');
            }]);
        }

        if (! $request->user()->hasRole('admin') && $request->user()->id !== $module->course->teacher_id) {
            $query->visible()->published();
        }

        return LessonResource::collection($query->get());
    }

    public function store(StoreLessonRequest $request, Module $module): JsonResponse
    {
        $this->authorize('create', [Lesson::class, $module]);

        $validated = $request->validated();
        $validated['module_id'] = $module->id;

        if (isset($validated['content'])) {
            $validated['content'] = $this->htmlSanitizer->sanitize($validated['content']);
        }

        if (! isset($validated['order'])) {
            $validated['order'] = $module->lessons()->count();
        }

        $lesson = Lesson::create($validated);

        $this->activityLogService->log(
            $request->user(),
            'lesson_created',
            "Created lesson '{$lesson->title}' in module '{$module->title}'",
            $lesson
        );

        return response()->json([
            'data' => new LessonResource($lesson->load('resources')),
            'message' => 'Lesson created successfully.',
        ], 201);
    }

    public function show(Request $request, Lesson $lesson): LessonResource
    {
        $this->authorize('view', $lesson);

        $user = $request->user();
        if ($user && $user->hasRole('student')) {
            $lesson->loadExists(['completions as is_completed' => function ($q) use ($user) {
                $q->where('student_id', $user->id)->where('status', 'completed');
            }]);
        }

        return new LessonResource($lesson->load(['resources' => function ($q) use ($request, $lesson) {
            if (! $request->user()->hasRole('admin') && $request->user()->id !== $lesson->module->course->teacher_id) {
                $q->visible()->published();
            }
        }]));
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): LessonResource
    {
        $this->authorize('update', $lesson);

        $validated = $request->validated();

        if (array_key_exists('content', $validated) && $validated['content'] !== null) {
            $validated['content'] = $this->htmlSanitizer->sanitize($validated['content']);
        }

        $lesson->update($validated);

        $this->activityLogService->log(
            $request->user(),
            'lesson_updated',
            "Updated lesson '{$lesson->title}'",
            $lesson
        );

        return new LessonResource($lesson->load('resources'));
    }

    public function destroy(Request $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('delete', $lesson);

        $title = $lesson->title;
        $lesson->delete();

        $this->activityLogService->log(
            $request->user(),
            'lesson_deleted',
            "Deleted lesson '{$title}'",
            $lesson
        );

        return response()->json(null, 204);
    }

    public function publish(Request $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('publish', $lesson);

        $lesson->update(['status' => 'published', 'is_visible' => true]);

        return response()->json([
            'data' => new LessonResource($lesson),
            'message' => 'Lesson published successfully.',
        ]);
    }

    public function unpublish(Request $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('publish', $lesson);

        $lesson->update(['status' => 'draft']);

        return response()->json([
            'data' => new LessonResource($lesson),
            'message' => 'Lesson unpublished successfully.',
        ]);
    }

    public function reorder(Request $request, Module $module): JsonResponse
    {
        $this->authorize('update', $module);

        $validated = $request->validate([
            'lesson_ids' => ['required', 'array'],
            'lesson_ids.*' => ['required', 'integer', 'exists:lessons,id'],
        ]);

        $this->courseStructureService->reorderLessons($module, $validated['lesson_ids']);

        return response()->json(['message' => 'Lessons reordered successfully.']);
    }

    public function complete(Request $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('view', $lesson);

        $user = $request->user();
        if (! $user->hasRole('student')) {
            abort(403, 'Only students can mark lessons as complete.');
        }

        $completion = $this->completionService->markCompleted($user, $lesson, true);

        return response()->json([
            'data' => [
                'lesson_id' => $lesson->id,
                'status' => $completion->status,
                'completed_at' => $completion->completed_at?->toISOString(),
            ],
            'message' => 'Lesson marked as complete.',
        ]);
    }

    public function navigation(Request $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('view', $lesson);

        $course = $lesson->module->course;
        $user = $request->user();
        $isTeacherOrAdmin = $user->hasRole('admin') || $user->id === $course->teacher_id;

        // Fetch all published/visible lessons in this course ordered by module.order, lesson.order
        $modulesQuery = $course->modules()->orderBy('order');
        if (! $isTeacherOrAdmin) {
            $modulesQuery->visible()->published();
        }
        $modules = $modulesQuery->pluck('id');

        $lessonsQuery = Lesson::whereIn('module_id', $modules)
            ->join('modules', 'lessons.module_id', '=', 'modules.id')
            ->select('lessons.*')
            ->orderBy('modules.order', 'asc')
            ->orderBy('lessons.order', 'asc');

        if (! $isTeacherOrAdmin) {
            $lessonsQuery->where('lessons.is_visible', true)->where('lessons.status', 'published');
        }

        $allLessons = $lessonsQuery->get();

        $currentIndex = $allLessons->search(fn ($item) => $item->id === $lesson->id);

        $prevLesson = ($currentIndex !== false && $currentIndex > 0) ? $allLessons->get($currentIndex - 1) : null;
        $nextLesson = ($currentIndex !== false && $currentIndex < $allLessons->count() - 1) ? $allLessons->get($currentIndex + 1) : null;

        return response()->json([
            'data' => [
                'current_lesson_id' => $lesson->id,
                'previous_lesson' => $prevLesson ? [
                    'id' => $prevLesson->id,
                    'title' => $prevLesson->title,
                    'module_id' => $prevLesson->module_id,
                ] : null,
                'next_lesson' => $nextLesson ? [
                    'id' => $nextLesson->id,
                    'title' => $nextLesson->title,
                    'module_id' => $nextLesson->module_id,
                ] : null,
            ],
        ]);
    }
}
