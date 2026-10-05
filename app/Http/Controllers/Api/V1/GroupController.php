<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Models\Course;
use App\Models\Group;
use App\Models\User;
use App\Services\Group\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

use App\Http\Requests\StoreGroupRequest;
use App\Http\Requests\UpdateGroupRequest;

class GroupController extends Controller
{
    public function __construct(protected GroupService $groupService) {}

    public function index(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('viewAny', [Group::class, $course]);

        $groups = Group::where('course_id', $course->id)
            ->with('members')
            ->get();

        return response()->json([
            'success' => true,
            'data' => GroupResource::collection($groups),
        ]);
    }

    public function store(StoreGroupRequest $request, Course $course): JsonResponse
    {
        Gate::authorize('create', [Group::class, $course]);

        $validated = $request->validated();

        $group = $this->groupService->createGroup($course, $validated['name'], $validated['description'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Group created successfully.',
            'data' => new GroupResource($group->load('members')),
        ], 201);
    }

    public function update(UpdateGroupRequest $request, Group $group): JsonResponse
    {
        Gate::authorize('update', $group);

        $validated = $request->validated();

        $group->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Group updated successfully.',
            'data' => new GroupResource($group->load('members')),
        ]);
    }

    public function destroy(Group $group): JsonResponse
    {
        Gate::authorize('delete', $group);

        $group->delete();

        return response()->json([
            'success' => true,
            'message' => 'Group deleted successfully.',
        ]);
    }

    public function addMember(Request $request, Group $group): JsonResponse
    {
        Gate::authorize('update', $group);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $student = User::findOrFail($validated['user_id']);

        try {
            $this->groupService->addMember($group, $student);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Member added to group successfully.',
            'data' => new GroupResource($group->fresh('members')),
        ]);
    }

    public function removeMember(Group $group, User $user): JsonResponse
    {
        Gate::authorize('update', $group);

        $this->groupService->removeMember($group, $user);

        return response()->json([
            'success' => true,
            'message' => 'Member removed from group successfully.',
            'data' => new GroupResource($group->fresh('members')),
        ]);
    }
}
