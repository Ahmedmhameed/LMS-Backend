<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ForumResource;
use App\Models\Course;
use App\Models\Forum;
use App\Services\Discussion\ForumService;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\StoreForumRequest;
use App\Http\Requests\UpdateForumRequest;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    public function __construct(
        protected ForumService $forumService
    ) {}

    public function index(Request $request, Course $course): JsonResponse
    {
        $this->authorize('viewAny', [Forum::class, $course]);

        $forums = Forum::where('course_id', $course->id)
            ->withCount('threads')
            ->orderBy('is_pinned', 'desc')
            ->latest()
            ->paginate(15);

        return ForumResource::collection($forums)->response();
    }

    public function store(StoreForumRequest $request, Course $course): JsonResponse
    {
        $this->authorize('create', [Forum::class, $course]);

        $validated = $request->validated();

        $validated['course_id'] = $course->id;
        $forum = Forum::create($validated);

        return response()->json([
            'data' => new ForumResource($forum),
            'message' => 'Forum created successfully.',
        ], 201);
    }

    public function show(Forum $forum): JsonResponse
    {
        $this->authorize('view', $forum);

        return response()->json([
            'data' => new ForumResource($forum),
        ]);
    }

    public function update(UpdateForumRequest $request, Forum $forum): JsonResponse
    {
        $this->authorize('update', $forum);

        $validated = $request->validated();

        $forum->update($validated);

        return response()->json([
            'data' => new ForumResource($forum),
            'message' => 'Forum updated successfully.',
        ]);
    }

    public function destroy(Forum $forum): JsonResponse
    {
        $this->authorize('delete', $forum);

        $forum->delete();

        return response()->json(null, 204);
    }

    public function search(Request $request, Course $course): JsonResponse
    {
        $this->authorize('viewAny', [Forum::class, $course]);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $results = $this->forumService->searchThreads($course, $request->user(), $validated['q']);

        return response()->json($results);
    }
}
