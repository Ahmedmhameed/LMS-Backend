<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\Grading\AnswerPersistenceService;
use App\Services\Grading\ObjectiveGraderService;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function __construct(
        protected ObjectiveGraderService $objectiveGraderService,
        protected AnswerPersistenceService $answerPersistenceService,
    ) {}

    public function create(Assignment $assignment)
    {
        $user = request()->user();

        $this->authorize('view', $assignment);

        $assignment->load(['questions' => fn ($q) => $q->with('topic'), 'course']);

        $submission = Submission::firstOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $user->id,
            ],
            [
                'status' => SubmissionStatus::InProgress->value,
            ]
        );

        $submission->load(['answers' => fn ($q) => $q->with('question')]);

        return view('dashboard.student.take-Assignment', compact('assignment', 'submission'));
    }

    public function store(Request $request, Assignment $assignment)
    {
        $user = $request->user();

        $submission = Submission::firstOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $user->id,
            ]
        );

        $this->authorize('submit', $submission);

        $validated = $request->validate([
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|exists:questions,id',
            'answers.*.answer_text' => 'nullable|string',
            'answers.*.selected_option' => 'nullable|string',
        ]);

        $this->answerPersistenceService->saveAnswers($submission, $validated['answers'], $user);

        return back()->with('status', 'Progress saved.');
    }

    public function submit(Request $request, Assignment $assignment)
    {
        $user = $request->user();

        $submission = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->firstOrFail();

        $this->authorize('submit', $submission);

        if ($submission->status === SubmissionStatus::InProgress) {
            $submission->update([
                'status' => SubmissionStatus::Submitted->value,
                'submitted_at' => $submission->submitted_at ?? now(),
            ]);
        }

        return redirect()->route('submissions.results', $submission);
    }

    public function results(Submission $submission)
    {
        $user = request()->user();

        $this->authorize('view', $submission);

        if ($user->hasRole('student') && $submission->status !== SubmissionStatus::Released) {
            abort(403, 'Results have not been released yet.');
        }

        $submission->load('answers.question');

        return view('dashboard.student.assignment-results', [
            'submission' => $submission,
            'answers' => $submission->answers,
        ]);
    }
}
