<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RubricResource;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Rubric;
use App\Models\Submission;
use App\Services\Gradebook\GradebookService;
use App\Services\Grading\RubricService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

use App\Http\Requests\StoreRubricRequest;
use App\Http\Requests\RubricGradeSubmissionRequest;

class RubricController extends Controller
{
    public function __construct(
        protected RubricService $rubricService,
        protected GradebookService $gradebookService
    ) {}

    public function index(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('viewAny', [Rubric::class, $course]);

        $rubrics = Rubric::where('course_id', $course->id)
            ->with('criteria.levels')
            ->get();

        return response()->json([
            'success' => true,
            'data' => RubricResource::collection($rubrics),
        ]);
    }

    public function store(StoreRubricRequest $request, Course $course): JsonResponse
    {
        Gate::authorize('create', [Rubric::class, $course]);

        $validated = $request->validated();

        $assignment = isset($validated['assignment_id']) ? Assignment::find($validated['assignment_id']) : null;
        $rubric = $this->rubricService->saveRubric($course, $validated, $assignment);

        if ($assignment) {
            $assignment->update(['rubric_id' => $rubric->id]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Rubric created successfully.',
            'data' => new RubricResource($rubric),
        ], 201);
    }

    public function show(Rubric $rubric): JsonResponse
    {
        Gate::authorize('view', $rubric);

        return response()->json([
            'success' => true,
            'data' => new RubricResource($rubric->load('criteria.levels')),
        ]);
    }

    public function gradeSubmission(RubricGradeSubmissionRequest $request, Submission $submission, Rubric $rubric): JsonResponse
    {
        // Enforce cross-course isolation: submission assignment course must match rubric course
        if ($submission->assignment->course_id !== $rubric->course_id) {
            return response()->json([
                'success' => false,
                'message' => 'The submission and rubric belong to different courses.',
            ], 422);
        }

        Gate::authorize('update', $rubric->course);
        Gate::authorize('review', $submission);

        $validated = $request->validated();

        $rubricGrade = $this->rubricService->gradeSubmissionWithRubric(
            $submission,
            $rubric,
            $request->user(),
            $validated['evaluations']
        );

        // Sync with gradebook
        $this->gradebookService->syncAssignmentGrade($submission);

        return response()->json([
            'success' => true,
            'message' => 'Submission graded with rubric successfully.',
            'data' => [
                'rubric_grade_id' => $rubricGrade->id,
                'total_score' => $rubricGrade->total_score,
                'graded_at' => $rubricGrade->graded_at->toIso8601String(),
            ],
        ]);
    }
}
