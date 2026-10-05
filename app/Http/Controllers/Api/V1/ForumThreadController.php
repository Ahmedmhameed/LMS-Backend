<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ForumThreadResource;
use App\Models\Forum;
use App\Models\ForumThread;
use App\Services\Discussion\ForumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ForumThreadController extends Controller
{
    public function __construct(
        protected ForumService $forumService
    ) {}

    public function index(Request $request, Forum $forum): JsonResponse
    {
        $this->authorize('view', $forum);

        $threads = ForumThread::where('forum_id', $forum->id)
            ->with('author')
            ->withCount('posts')
            ->withMax('posts as latest_post_at', 'created_at')
            ->orderBy('is_pinned', 'desc')
            ->latest()
            ->paginate(15);

        return ForumThreadResource::collection($threads)->response();
    }

    public function store(Request $request, Forum $forum): JsonResponse
    {
        $this->authorize('create', [ForumThread::class, $forum]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $thread = $this->forumService->createThread($forum, $request->user(), $validated);

        return response()->json([
            'data' => new ForumThreadResource($thread->load('author')),
            'message' => 'Discussion thread created.',
        ], 201);
    }

    public function show(ForumThread $thread): JsonResponse
    {
        $this->authorize('view', $thread);

        $thread->load('author');

        return response()->json([
            'data' => new ForumThreadResource($thread),
        ]);
    }

    public function toggleLock(Request $request, ForumThread $thread): JsonResponse
    {
        $this->authorize('moderate', $thread);

        if ($thread->is_locked) {
            $updated = $this->forumService->unlockThread($thread, $request->user());
            $msg = 'Thread unlocked.';
        } else {
            $updated = $this->forumService->lockThread($thread, $request->user());
            $msg = 'Thread locked.';
        }

        return response()->json([
            'data' => new ForumThreadResource($updated),
            'message' => $msg,
        ]);
    }

    public function togglePin(Request $request, ForumThread $thread): JsonResponse
    {
        $this->authorize('moderate', $thread);

        $thread->update(['is_pinned' => ! $thread->is_pinned]);

        return response()->json([
            'data' => new ForumThreadResource($thread),
            'message' => $thread->is_pinned ? 'Thread pinned.' : 'Thread unpinned.',
        ]);
    }

    public function archive(Request $request, ForumThread $thread): JsonResponse
    {
        $this->authorize('moderate', $thread);

        $archived = $this->forumService->archiveThread($thread, $request->user());

        return response()->json([
            'data' => new ForumThreadResource($archived),
            'message' => 'Thread archived.',
        ]);
    }

    public function destroy(ForumThread $thread): JsonResponse
    {
        $this->authorize('delete', $thread);

        $thread->delete();

        return response()->json(null, 204);
    }
}
