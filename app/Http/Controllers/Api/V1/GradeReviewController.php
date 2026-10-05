<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\OverrideAnswerRequest;
use App\Http\Resources\AnswerReviewResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\Grading\AnswerOverrideService;
use App\Services\Grading\GradeReleaseService;
use Illuminate\Http\Request;

class GradeReviewController extends Controller
{
    public function __construct(
        protected AnswerOverrideService $answerOverrideService,
        protected GradeReleaseService $gradeReleaseService,
    ) {}

    public function teacherIndex(Request $request)
    {
        $user = $request->user();

        $query = Submission::query()->with(['student', 'assignment.course', 'answers' => fn ($q) => $q->with('question')]);

        if (! $user->hasRole('admin')) {
            $assignmentIds = Assignment::where('teacher_id', $user->id)->pluck('id');
            $query->whereIn('assignment_id', $assignmentIds);
        }

        $submissions = $query->latest()->get();

        return SubmissionResource::collection($submissions);
    }

    public function index(Request $request, Assignment $assignment)
    {
        $this->authorize('viewAllForAssignment', $assignment);

        $submissions = $assignment->submissions()
            ->with(['student', 'answers' => fn ($q) => $q->with('question')])
            ->latest()
            ->get();

        return SubmissionResource::collection($submissions);
    }

    public function show(Request $request, Submission $submission)
    {
        $this->authorize('review', $submission);

        $submission->load(['student', 'assignment.course', 'answers' => fn ($q) => $q->with('question')]);

        return new SubmissionResource($submission);
    }

    public function override(OverrideAnswerRequest $request, Answer $answer)
    {
        $this->authorize('overrideScore', $answer);

        $validated = $request->validated();

        $this->answerOverrideService->override(
            $answer,
            (int) $validated['teacher_score'],
            $validated['teacher_feedback'],
            $request->user()
        );

        return new AnswerReviewResource($answer->loadMissing('question'));
    }

    public function release(Request $request, Submission $submission)
    {
        $this->authorize('release', $submission);

        $this->gradeReleaseService->release($submission);

        return new SubmissionResource($submission);
    }

}
