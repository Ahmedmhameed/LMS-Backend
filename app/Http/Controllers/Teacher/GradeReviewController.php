<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Services\Grading\AnswerOverrideService;
use App\Services\Grading\GradeReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GradeReviewController extends Controller
{
    public function __construct(
        protected AnswerOverrideService $answerOverrideService,
        protected GradeReleaseService $gradeReleaseService,
    ) {}

    public function show(Request $request, Submission $submission): View
    {
        $this->authorize('review', $submission);

        $submission->load(['student', 'assignment.course', 'answers' => fn ($q) => $q->with('question')]);

        return view('dashboard.teacher.grade-review', compact('submission'));
    }

    public function override(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('review', $submission);

        $validated = $request->validate([
            'answer_id' => 'required|exists:answers,id',
            'teacher_score' => 'required|numeric|min:0',
            'teacher_feedback' => 'nullable|string|max:5000',
        ]);

        $answer = $submission->answers()->findOrFail($validated['answer_id']);
        $this->authorize('overrideScore', $answer);

        $this->answerOverrideService->override(
            $answer,
            (int) $validated['teacher_score'],
            $validated['teacher_feedback'],
            $request->user()
        );

        return back()->with('status', 'Score override saved.');
    }

    public function release(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('review', $submission);

        $answer = $submission->answers()->firstOrFail();
        $this->authorize('release', $answer);

        $this->gradeReleaseService->release($submission);

        return back()->with('status', 'Grades released to student.');
    }
}
