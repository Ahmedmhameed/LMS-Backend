<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Messaging\BlockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BlockController extends Controller
{
    public function __construct(
        protected BlockService $blockService
    ) {}

    /**
     * Block a user.
     */
    public function store(Request $request, User $user): JsonResponse
    {
        Gate::authorize('block', $user);

        $this->blockService->blockUser($request->user(), $user);

        return response()->json([
            'message' => 'User blocked successfully.',
        ], 201);
    }

    /**
     * Unblock a user.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('unblock', $user);

        $this->blockService->unblockUser($request->user(), $user);

        return response()->json([
            'message' => 'User unblocked successfully.',
        ]);
    }
}
