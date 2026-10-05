<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\SelfEnrollRequest;
use App\Http\Controllers\FormRequests\StoreEnrollmentCodeRequest;
use App\Http\Resources\CourseEnrollmentCodeResource;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Models\CourseEnrollmentCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class SelfEnrollmentController extends Controller
{
    public function __construct(
        protected \App\Services\Enrollment\SelfEnrollmentService $enrollmentService
    ) {}

    public function generate(StoreEnrollmentCodeRequest $request, Course $course): JsonResponse
    {
        $this->authorize('update', $course);

        $code = $this->enrollmentService->generateCode($course, $request->validated());

        return response()->json([
            'data' => new CourseEnrollmentCodeResource($code),
            'message' => 'Enrollment passcode generated successfully.',
        ], 201);
    }

    public function showCode(Course $course): JsonResponse
    {
        $this->authorize('update', $course);

        $code = $course->enrollmentCodes()->where('is_active', true)->latest()->first();

        return response()->json([
            'data' => $code ? new CourseEnrollmentCodeResource($code) : null,
        ]);
    }

    public function enroll(SelfEnrollRequest $request): JsonResponse
    {
        $codeStr = strtoupper(trim($request->input('code')));
        $enrollmentCode = CourseEnrollmentCode::where('code', $codeStr)->first();

        if (! $enrollmentCode || ! $enrollmentCode->isValid()) {
            return response()->json([
                'message' => 'Invalid, expired, or inactive enrollment code.',
            ], 422);
        }

        $course = $enrollmentCode->course;
        $user = $request->user();

        if ($course->students()->where('users.id', $user->id)->exists()) {
            return response()->json([
                'message' => 'You are already enrolled in this course.',
                'data' => new CourseResource($course),
            ], 200);
        }

        $this->enrollmentService->enrollUser($enrollmentCode, $user);

        return response()->json([
            'data' => new CourseResource($course),
            'message' => "Successfully enrolled in course: {$course->name}",
        ], 201);
    }

    public function join(Course $course): JsonResponse
    {
        $this->authorize('join', $course);

        $user = request()->user();

        if ($course->students()->where('users.id', $user->id)->exists()) {
            return response()->json([
                'message' => 'You are already in this course or have a pending request.',
                'data' => new CourseResource($course),
            ], 200);
        }

        $this->enrollmentService->joinCourse($course, $user);

        $status = $course->enrollment_mode->value === 'approval_required' ? 'pending' : 'active';
        $course->user_enrollment_status = $status;

        $message = $status === 'pending'
            ? "Enrollment request submitted for {$course->name}."
            : "Successfully enrolled in course: {$course->name}";

        return response()->json([
            'data' => new CourseResource($course),
            'message' => $message,
        ], 201);
    }
}
