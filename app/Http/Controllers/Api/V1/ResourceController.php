<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreResourceRequest;
use App\Http\Controllers\FormRequests\UpdateResourceRequest;
use App\Http\Resources\ResourceResource;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Resource;
use App\Services\FileStorageService;
use App\Services\Progress\ActivityCompletionService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceController extends Controller
{
    public function __construct(
        protected FileStorageService $fileStorageService,
        protected ActivityCompletionService $completionService
    ) {}

    public function store(StoreResourceRequest $request, Module $module): JsonResponse
    {
        $dummyResource = new Resource(['module_id' => $module->id]);
        $dummyResource->setRelation('module', $module);
        $this->authorize('create', $dummyResource);

        $validated = $request->validated();
        $validated['module_id'] = $module->id;

        if (! isset($validated['order'])) {
            $validated['order'] = $module->resources()->count();
        }

        if ($request->hasFile('file') && $validated['type'] === 'file') {
            $fileData = $this->fileStorageService->storeResourceFile($request->file('file'));
            $validated = array_merge($validated, $fileData);
        }

        $resource = Resource::create($validated);

        return response()->json([
            'data' => new ResourceResource($resource),
            'message' => 'Resource created successfully.',
        ], 201);
    }

    public function storeForLesson(StoreResourceRequest $request, Lesson $lesson): JsonResponse
    {
        $dummyResource = new Resource(['lesson_id' => $lesson->id, 'module_id' => $lesson->module_id]);
        $dummyResource->setRelation('lesson', $lesson);
        $dummyResource->setRelation('module', $lesson->module);
        $this->authorize('create', $dummyResource);

        $validated = $request->validated();
        $validated['lesson_id'] = $lesson->id;
        $validated['module_id'] = $lesson->module_id;

        if (! isset($validated['order'])) {
            $validated['order'] = $lesson->resources()->count();
        }

        if ($request->hasFile('file') && $validated['type'] === 'file') {
            $fileData = $this->fileStorageService->storeResourceFile($request->file('file'));
            $validated = array_merge($validated, $fileData);
        }

        $resource = Resource::create($validated);

        return response()->json([
            'data' => new ResourceResource($resource),
            'message' => 'Lesson resource created successfully.',
        ], 201);
    }

    public function show(Resource $resource): ResourceResource
    {
        $this->authorize('view', $resource);

        if (request()->user()?->hasRole('student')) {
            $this->completionService->markCompleted(request()->user(), $resource);
        }

        return new ResourceResource($resource);
    }

    public function update(UpdateResourceRequest $request, Resource $resource): ResourceResource
    {
        $this->authorize('update', $resource);

        $resource->update($request->validated());

        return new ResourceResource($resource);
    }

    public function destroy(Resource $resource): JsonResponse
    {
        $this->authorize('delete', $resource);

        $resource->delete();

        return response()->json(null, 204);
    }

    public function download(Resource $resource): StreamedResponse
    {
        $this->authorize('view', $resource);

        if ($resource->type !== 'file') {
            abort(400, 'Resource is not a file.');
        }

        if (request()->user()?->hasRole('student')) {
            $this->completionService->markCompleted(request()->user(), $resource);
        }

        return $this->fileStorageService->streamResourceFile($resource);
    }
}
