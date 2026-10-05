<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\OverrideGradeRequest;
use App\Models\Course;
use App\Models\GradeCategory;
use App\Models\GradeItem;
use App\Models\User;
use App\Services\Gradebook\GradebookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use App\Http\Requests\StoreGradeCategoryRequest;

class GradebookController extends Controller
{
    public function __construct(
        protected GradebookService $gradebookService
    ) {}

    public function teacherMatrix(Request $request, Course $course): JsonResponse
    {
        $this->authorize('update', $course);

        $data = $this->gradebookService->getCourseGradebookMatrix($course);

        return response()->json([
            'data' => $data,
        ]);
    }

    public function studentView(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        $this->authorize('participateAsStudent', $course);

        $data = $this->gradebookService->calculateStudentCourseGrade($course, $user);

        return response()->json([
            'data' => $data,
        ]);
    }

    public function storeCategory(StoreGradeCategoryRequest $request, Course $course): JsonResponse
    {
        $this->authorize('update', $course);

        $validated = $request->validated();

        $category = GradeCategory::create([
            'course_id' => $course->id,
            'name' => $validated['name'],
            'weight_percent' => $validated['weight_percent'],
        ]);

        return response()->json([
            'data' => $category,
            'message' => 'Grade category created successfully.',
        ], 201);
    }

    public function overrideGrade(OverrideGradeRequest $request, GradeItem $item): JsonResponse
    {
        $this->authorize('update', $item->course);

        $validated = $request->validated();
        $student = User::findOrFail($validated['student_id']);

        $studentGrade = $this->gradebookService->overrideGrade(
            $item,
            $student,
            (float) $validated['override_score'],
            $request->user(),
            $validated['override_reason'] ?? null
        );

        return response()->json([
            'data' => $studentGrade,
            'message' => 'Student grade overridden successfully.',
        ]);
    }
}
