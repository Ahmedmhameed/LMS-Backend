<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\QuizAttemptAnswer;
use App\Services\Quiz\QuizAttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizAttemptAnswerController extends Controller
{
    public function __construct(
        protected QuizAttemptService $quizAttemptService
    ) {}

    public function override(Request $request, QuizAttemptAnswer $quizAttemptAnswer): JsonResponse
    {
        $validated = $request->validate([
            'teacher_score' => 'required|numeric|min:0',
            'teacher_feedback' => 'nullable|string',
        ]);

        $attempt = $quizAttemptAnswer->attempt;

        $this->authorize('grade', $attempt);

        $updatedAnswer = $this->quizAttemptService->overrideAnswerGrade(
            $quizAttemptAnswer,
            (float) $validated['teacher_score'],
            $validated['teacher_feedback'] ?? null,
            $request->user()
        );

        return response()->json([
            'data' => [
                'id' => $updatedAnswer->id,
                'quiz_attempt_id' => $updatedAnswer->quiz_attempt_id,
                'question_id' => $updatedAnswer->question_id,
                'teacher_score' => (float) $updatedAnswer->teacher_score,
                'teacher_feedback' => $updatedAnswer->teacher_feedback,
                'final_score' => (float) $updatedAnswer->final_score,
                'graded_by' => $updatedAnswer->graded_by instanceof \BackedEnum ? $updatedAnswer->graded_by->value : (string) $updatedAnswer->graded_by,
            ],
            'message' => 'Quiz answer grade overridden successfully.',
        ]);
    }
}
