<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\Enrollment\EnrollmentService;
use Illuminate\Http\Request;

class CourseEnrollmentController extends Controller
{
    public function __construct(protected EnrollmentService $enrollmentService) {}

    public function store(Request $request, Course $course)
    {
        $this->authorize('manageEnrollment', $course);

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'status' => 'nullable|string|in:pending,active,suspended,cancelled,completed',
        ]);

        $student = User::findOrFail($request->user_id);
        $status = $request->input('status', 'active');

        $this->enrollmentService->enroll($course, $student, $status);

        return response()->noContent()->setStatusCode(201);
    }

    public function updateStatus(Request $request, Course $course, User $user)
    {
        $this->authorize('manageEnrollment', $course);

        $request->validate([
            'status' => 'required|string|in:pending,active,suspended,cancelled,completed',
        ]);

        $this->enrollmentService->updateStatus($course, $user, $request->status);

        return response()->json([
            'message' => "Enrollment status updated to {$request->status}.",
            'status' => $request->status,
        ]);
    }

    public function approve(Request $request, Course $course, User $user)
    {
        $this->authorize('manageEnrollment', $course);

        $this->enrollmentService->updateStatus($course, $user, 'active');

        return response()->json([
            'message' => 'Enrollment approved successfully.',
            'status' => 'active',
        ]);
    }

    public function suspend(Request $request, Course $course, User $user)
    {
        $this->authorize('manageEnrollment', $course);

        $this->enrollmentService->updateStatus($course, $user, 'suspended');

        return response()->json([
            'message' => 'Enrollment suspended successfully.',
            'status' => 'suspended',
        ]);
    }

    public function cancel(Request $request, Course $course, User $user)
    {
        $this->authorize('manageEnrollment', $course);

        $this->enrollmentService->updateStatus($course, $user, 'cancelled');

        return response()->json([
            'message' => 'Enrollment cancelled successfully.',
            'status' => 'cancelled',
        ]);
    }

    public function destroy(Request $request, Course $course, User $user)
    {
        $this->authorize('manageEnrollment', $course);

        if (! $course->students()->where('users.id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Student is not enrolled in this course.',
            ], 404);
        }

        $this->enrollmentService->unenroll($course, $user);

        return response()->noContent();
    }
}
