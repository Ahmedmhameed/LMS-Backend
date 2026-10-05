<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ForumPostResource;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Services\Discussion\ForumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ForumPostController extends Controller
{
    public function __construct(
        protected ForumService $forumService
    ) {}

    public function index(Request $request, ForumThread $thread): JsonResponse
    {
        $this->authorize('view', $thread);

        $posts = ForumPost::where('thread_id', $thread->id)
            ->with('author')
            ->oldest()
            ->paginate(20);

        return ForumPostResource::collection($posts)->response();
    }

    public function store(Request $request, ForumThread $thread): JsonResponse
    {
        $this->authorize('reply', $thread);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $post = $this->forumService->replyToThread($thread, $request->user(), $validated['body']);

        return response()->json([
            'data' => new ForumPostResource($post->load('author')),
            'message' => 'Reply posted successfully.',
        ], 201);
    }

    public function update(Request $request, ForumPost $post): JsonResponse
    {
        $this->authorize('update', $post);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $post->update(['body' => $validated['body']]);

        return response()->json([
            'data' => new ForumPostResource($post->load('author')),
            'message' => 'Post updated.',
        ]);
    }

    public function destroy(ForumPost $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return response()->json(null, 204);
    }
}
