<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAnswerRequest;
use App\Http\Resources\AnswerResource;
use App\Http\Resources\AnswerReviewResource;
use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Http\Request;

class AnswerController extends Controller
{
    public function index(Request $request, Assignment $assignment, Submission $submission)
    {
        $this->authorize('viewReleasedResult', $submission);

        $answers = $submission->answers()->with('question')->get();

        return AnswerResource::collection($answers);
    }

    public function show(Request $request, Assignment $assignment, Submission $submission, Answer $answer)
    {
        $this->authorize('viewReleasedResult', $answer->submission);

        $user = $request->user();

        if ($user->hasRole('teacher') || $user->hasRole('admin')) {
            return new AnswerReviewResource($answer);
        }

        return new AnswerResource($answer);
    }

    public function update(UpdateAnswerRequest $request, Assignment $assignment, Submission $submission, Answer $answer)
    {
        $this->authorize('update', $answer);

        $answer->update($request->validated());

        return new AnswerReviewResource($answer);
    }
}
