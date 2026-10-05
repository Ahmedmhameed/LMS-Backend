<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\UpdateAnswersRequest;
use App\Http\Resources\SubmissionCollection;
use App\Http\Resources\SubmissionResource;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\Grading\AnswerPersistenceService;
use App\Services\Grading\ObjectiveGraderService;
use App\Services\Progress\ActivityCompletionService;
use Illuminate\Http\Request;

use App\Http\Requests\SubmitAttemptRequest;

class SubmissionController extends Controller
{
    public function __construct(
        protected ObjectiveGraderService $objectiveGraderService,
        protected AnswerPersistenceService $answerPersistenceService,
        protected ActivityCompletionService $completionService,
    ) {}

    public function store(Request $request, Assignment $assignment)
    {
        $this->authorize('createSubmission', $assignment);

        $user = $request->user();

        $submission = Submission::firstOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $user->id,
            ],
            [
                'status' => 'in_progress',
            ]
        );

        $submission->load(['answers' => fn ($q) => $q->with('question')]);

        return (new SubmissionResource($submission))
            ->response()
            ->setStatusCode(201);
    }


    public function index(Request $request)
    {
        $user = $request->user();

        $submissions = Submission::where('student_id', $user->id)
            ->with(['assignment.course', 'answers'])
            ->latest()
            ->paginate(15);

        return new SubmissionCollection($submissions);
    }

    public function updateAnswers(UpdateAnswersRequest $request, Submission $submission)
    {
        $this->authorize('submit', $submission);

        $this->answerPersistenceService->saveAnswers($submission, $request->validated('answers'), $request->user());

        $submission->load('answers.question');

        return (new SubmissionResource($submission))
            ->additional(['message' => 'Answers saved.']);
    }

    public function submit(Request $request, Submission $submission)
    {
        $this->authorize('submit', $submission);

        if ($submission->status !== SubmissionStatus::InProgress) {
            return (new SubmissionResource($submission))
                ->additional(['message' => 'Submission already finalized.']);
        }

        $pointsOverrideMap = $submission->assignment->questions()
            ->pluck('assignment_question.points_override', 'questions.id')
            ->toArray();

        foreach ($submission->answers()->with('question')->get() as $answer) {
            $question = $answer->question;
            if ($question && ! $question->type->requiresAiGrading() && $answer->final_score === null) {
                $overridePoints = isset($pointsOverrideMap[$question->id]) && $pointsOverrideMap[$question->id] !== null
                    ? (float) $pointsOverrideMap[$question->id]
                    : null;
                $this->objectiveGraderService->grade($answer, $overridePoints);
            }
        }

        $submission->update([
            'status' => SubmissionStatus::Submitted->value,
            'submitted_at' => $submission->submitted_at ?? now(),
        ]);

        $this->completionService->markCompleted($request->user(), $submission->assignment);

        return (new SubmissionResource($submission))
            ->additional(['message' => 'Submission finalized.']);
    }

    public function results(Request $request, Submission $submission)
    {
        $user = $request->user();

        $this->authorize('view', $submission);

        if ($user->hasRole('student') && $submission->status->value !== 'released' && $submission->status !== 'released') {
            abort(403, 'Results have not been released yet.');
        }

        $submission->load(['answers.question', 'activeVersion.files']);

        return new SubmissionResource($submission);
    }

    public function submitAttempt(SubmitAttemptRequest $request, Assignment $assignment)
    {
        $validated = $request->validated();

        $submissionService = app(\App\Services\Assignment\AssignmentSubmissionService::class);

        try {
            $version = $submissionService->submitAttempt(
                $assignment,
                $request->user(),
                $validated['submission_text'] ?? null,
                $request->file('files') ?? []
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $this->completionService->markCompleted($request->user(), $assignment);

        return response()->json([
            'success' => true,
            'message' => 'Assignment submitted successfully.',
            'data' => new \App\Http\Resources\SubmissionVersionResource($version),
        ], 201);
    }
}
