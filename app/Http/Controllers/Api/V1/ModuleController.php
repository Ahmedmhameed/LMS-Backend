<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreModuleRequest;
use App\Http\Controllers\FormRequests\UpdateModuleRequest;
use App\Http\Resources\ModuleResource;
use App\Models\Course;
use App\Models\Module;
use App\Services\Academic\CourseStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ModuleController extends Controller
{
    public function __construct(
        protected CourseStructureService $courseStructureService
    ) {}

    public function index(Request $request, Course $course): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Module::class, $course]);

        $user = $request->user();

        $query = $course->modules()->orderBy('order')->with([
            'lessons' => function ($q) use ($course, $user) {
                if ($user && $user->hasRole('student')) {
                    $q->withExists(['completions as is_completed' => function ($q2) use ($user) {
                        $q2->where('student_id', $user->id)->where('status', 'completed');
                    }]);
                }
                if (! $user->hasRole('admin') && $user->id !== $course->teacher_id) {
                    $q->visible()->published();
                }
            },
            'resources' => function ($q) use ($request, $course) {
                if (! $request->user()->hasRole('admin') && $request->user()->id !== $course->teacher_id) {
                    $q->visible()->published();
                }
            },
        ]);

        if (! $request->user()->hasRole('admin') && $request->user()->id !== $course->teacher_id) {
            $query->visible()->published();
        }

        return ModuleResource::collection($query->get());
    }

    public function store(StoreModuleRequest $request, Course $course): JsonResponse
    {
        $this->authorize('create', [Module::class, $course]);

        $validated = $request->validated();
        $validated['course_id'] = $course->id;

        if (! isset($validated['order'])) {
            $validated['order'] = $course->modules()->count();
        }

        $module = Module::create($validated);

        return response()->json([
            'data' => new ModuleResource($module->load(['lessons', 'resources'])),
            'message' => 'Module created successfully.',
        ], 201);
    }

    public function show(Request $request, Module $module): ModuleResource
    {
        $this->authorize('view', $module);

        $user = $request->user();

        return new ModuleResource($module->load([
            'lessons' => function ($q) use ($module, $user) {
                if ($user && $user->hasRole('student')) {
                    $q->withExists(['completions as is_completed' => function ($q2) use ($user) {
                        $q2->where('student_id', $user->id)->where('status', 'completed');
                    }]);
                }
                if (! $user->hasRole('admin') && $user->id !== $module->course->teacher_id) {
                    $q->visible()->published();
                }
            },
            'resources' => function ($q) use ($request, $module) {
                if (! $request->user()->hasRole('admin') && $request->user()->id !== $module->course->teacher_id) {
                    $q->visible()->published();
                }
            },
        ]));
    }

    public function update(UpdateModuleRequest $request, Module $module): ModuleResource
    {
        $this->authorize('update', $module);

        $module->update($request->validated());

        return new ModuleResource($module->load(['lessons', 'resources']));
    }

    public function destroy(Module $module): JsonResponse
    {
        $this->authorize('delete', $module);

        $module->delete();

        return response()->json(null, 204);
    }

    public function reorder(Request $request, Course $course): JsonResponse
    {
        $this->authorize('create', [Module::class, $course]);

        $validated = $request->validate([
            'module_ids' => ['required', 'array'],
            'module_ids.*' => ['required', 'integer', 'exists:modules,id'],
        ]);

        $this->courseStructureService->reorderModules($course, $validated['module_ids']);

        return response()->json(['message' => 'Modules reordered successfully.']);
    }
}
