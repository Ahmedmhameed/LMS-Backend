<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssignmentExtensionResource;
use App\Models\Assignment;
use App\Models\AssignmentExtension;
use App\Http\Requests\StoreAssignmentExtensionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssignmentExtensionController extends Controller
{
    public function index(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('viewAny', [AssignmentExtension::class, $assignment]);

        $extensions = AssignmentExtension::where('assignment_id', $assignment->id)
            ->with(['student', 'group', 'creator'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => AssignmentExtensionResource::collection($extensions),
        ]);
    }

    public function store(StoreAssignmentExtensionRequest $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('create', [AssignmentExtension::class, $assignment]);

        $validated = $request->validated();

        $studentId = $validated['student_id'] ?? null;
        $groupId = $validated['group_id'] ?? null;

        // Target exclusivity: Exactly one target must be supplied
        if (($studentId && $groupId) || (! $studentId && ! $groupId)) {
            return response()->json([
                'success' => false,
                'message' => 'Extension must target either a student or a group, not both and not neither.',
            ], 422);
        }

        // Course isolation
        if ($studentId) {
            $isEnrolled = $assignment->course->students()->where('users.id', $studentId)->exists();
            if (! $isEnrolled) {
                return response()->json([
                    'success' => false,
                    'message' => 'The specified student is not enrolled in this course.',
                ], 422);
            }
        }

        if ($groupId) {
            $group = \App\Models\Group::find($groupId);
            if (! $group || $group->course_id !== $assignment->course_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'The specified group does not belong to this course.',
                ], 422);
            }
        }

        // Atomic updateOrCreate strategy to prevent duplicate extensions for same target
        $extension = AssignmentExtension::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $studentId,
                'group_id' => $groupId,
            ],
            [
                'extended_due_at' => $validated['extended_due_at'],
                'reason' => $validated['reason'] ?? null,
                'created_by' => $request->user()->id,
            ]
        );

        // Send notifications
        if ($studentId) {
            $student = \App\Models\User::find($studentId);
            $student?->notify(new \App\Notifications\ExtensionGrantedNotification($extension));
        } elseif ($groupId) {
            $group = \App\Models\Group::find($groupId);
            if ($group) {
                foreach ($group->members as $member) {
                    $member->notify(new \App\Notifications\ExtensionGrantedNotification($extension));
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Assignment extension granted successfully.',
            'data' => new AssignmentExtensionResource($extension->load(['student', 'group', 'creator'])),
        ], 201);
    }

    public function destroy(AssignmentExtension $extension): JsonResponse
    {
        Gate::authorize('delete', $extension);

        $extension->delete();

        return response()->json([
            'success' => true,
            'message' => 'Extension removed successfully.',
        ]);
    }
}
