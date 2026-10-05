<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreQuizRequest;
use App\Http\Resources\QuizResource;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class QuizController extends Controller
{
    public function index(Request $request, Course $course): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Quiz::class, $course]);

        $query = $course->quizzes()->with('questions')->withCount('questions');

        if (! $request->user()->hasRole('admin') && $request->user()->id !== $course->teacher_id) {
            $query->where('status', 'published');
        }

        return QuizResource::collection($query->get());
    }

    public function store(StoreQuizRequest $request, Course $course): JsonResponse
    {
        $this->authorize('create', [Quiz::class, $course]);

        $validated = $request->validated();
        $validated['course_id'] = $course->id;
        $validated['teacher_id'] = $request->user()->id;

        $quiz = Quiz::create($validated);

        return response()->json([
            'data' => new QuizResource($quiz->load('questions')),
            'message' => 'Quiz created successfully.',
        ], 201);
    }

    public function show(Quiz $quiz): QuizResource
    {
        $this->authorize('view', $quiz);

        return new QuizResource($quiz->load(['questions'])->loadCount('questions'));
    }

    public function publish(Quiz $quiz): JsonResponse
    {
        $this->authorize('update', $quiz);

        if ($quiz->questions()->count() === 0) {
            return response()->json([
                'message' => 'Cannot publish a quiz with no questions.',
            ], 422);
        }

        $quiz->update(['status' => 'published']);

        return response()->json([
            'data' => new QuizResource($quiz),
            'message' => 'Quiz published successfully.',
        ]);
    }

    public function attachQuestion(Request $request, Quiz $quiz): JsonResponse
    {
        $this->authorize('update', $quiz);

        $request->validate([
            'question_id' => ['required', 'exists:questions,id'],
            'points_override' => ['nullable', 'numeric', 'min:0'],
        ]);

        $question = Question::whereHas('topic', function ($query) use ($quiz) {
            $query->where('course_id', $quiz->course_id);
        })->findOrFail($request->input('question_id'));
        $order = $quiz->questions()->count();

        $quiz->questions()->syncWithoutDetaching([
            $question->id => [
                'order' => $order,
                'points_override' => $request->input('points_override'),
            ],
        ]);

        return response()->json([
            'data' => new QuizResource($quiz->load('questions')),
            'message' => 'Question attached to quiz.',
        ]);
    }

    public function destroy(Quiz $quiz): JsonResponse
    {
        $this->authorize('delete', $quiz);

        $quiz->delete();

        return response()->json(null, 204);
    }
}
