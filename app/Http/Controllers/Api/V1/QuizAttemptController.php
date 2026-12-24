<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\SaveQuizAnswerRequest;
use App\Http\Resources\QuizAttemptResource;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Quiz\QuizAttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizAttemptController extends Controller
{
    public function __construct(
        protected QuizAttemptService $quizAttemptService
    ) {}

    public function start(Request $request, Quiz $quiz): JsonResponse
    {
        $this->authorize('view', $quiz);

        $attempt = $this->quizAttemptService->startAttempt($quiz, $request->user());

        return response()->json([
            'data' => new QuizAttemptResource($attempt->load('answers')),
            'message' => 'Quiz attempt started.',
        ], 201);
    }

    public function active(Request $request, Quiz $quiz): JsonResponse
    {
        $this->authorize('view', $quiz);

        $attempt = $this->quizAttemptService->getOrRestoreActiveAttempt($quiz, $request->user());

        return response()->json([
            'data' => $attempt ? new QuizAttemptResource($attempt->load('answers')) : null,
        ]);
    }

    public function show(QuizAttempt $attempt): QuizAttemptResource
    {
        $this->authorize('view', $attempt);

        return new QuizAttemptResource($attempt->load('answers'));
    }

    public function saveAnswer(SaveQuizAnswerRequest $request, QuizAttempt $attempt, Question $question): JsonResponse
    {
        $this->authorize('saveAnswer', [$attempt, $question]);

        $answer = $this->quizAttemptService->saveAnswer(
            $attempt,
            $question,
            $request->input('answer_text'),
            $request->input('selected_option')
        );

        return response()->json([
            'data' => new QuizAttemptResource($attempt->fresh(['answers'])),
            'message' => 'Answer autosaved.',
        ]);
    }

    public function submit(QuizAttempt $attempt): JsonResponse
    {
        $this->authorize('submit', $attempt);

        $finalAttempt = $this->quizAttemptService->submitAttempt($attempt);

        return response()->json([
            'data' => new QuizAttemptResource($finalAttempt->load('answers')),
            'message' => 'Quiz attempt finalized and submitted.',
        ]);
    }
}
