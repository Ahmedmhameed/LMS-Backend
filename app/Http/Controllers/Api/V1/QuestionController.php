<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreQuestionRequest;
use App\Http\Controllers\FormRequests\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\Course;
use App\Models\Topic;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function courseQuestions(Request $request, Course $course)
    {
        $this->authorize('view', $course);

        $assignmentId = $request->input('assignment_id');
        $quizId = $request->input('quiz_id');

        $attachedQuestionIds = [];
        $hasAttachedFilter = false;

        if ($assignmentId !== null) {
            $hasAttachedFilter = true;
            $assignment = $course->assignments()->where('assignments.id', $assignmentId)->first();
            if ($assignment) {
                $attachedQuestionIds = $assignment->questions()->pluck('questions.id')->toArray();
            }
        } elseif ($quizId !== null) {
            $hasAttachedFilter = true;
            $quiz = $course->quizzes()->where('quizzes.id', $quizId)->first();
            if ($quiz) {
                $attachedQuestionIds = $quiz->questions()->pluck('questions.id')->toArray();
            }
        }

        $questions = Question::whereHas('topic', function ($query) use ($course) {
            $query->where('course_id', $course->id);
        })->latest()->get();

        if ($hasAttachedFilter) {
            $questions->each(function ($question) use ($attachedQuestionIds) {
                $question->is_attached = in_array($question->id, $attachedQuestionIds);
            });
        }

        return QuestionResource::collection($questions);
    }

    public function index(Request $request, Topic $topic)
    {
        $this->authorize('view', $topic);

        $questions = $topic->questions()
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->string('difficulty')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->string('source')))
            ->when($request->filled('q'), fn ($q) => $q->where('prompt', 'like', '%'.$request->string('q').'%'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return QuestionResource::collection($questions);
    }

    public function store(StoreQuestionRequest $request, Topic $topic)
    {
        $this->authorize('create', [Question::class, $topic]);

        $validated = $request->validated();
        $validated['topic_id'] = $topic->id;
        $validated['created_by'] = $request->user()->id;
        $validated['source'] = QuestionSource::Manual->value;
        $validated['status'] = QuestionStatus::Approved->value;

        $question = Question::create($validated);

        return (new QuestionResource($question))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Question $question)
    {
        $this->authorize('view', $question);

        return new QuestionResource($question);
    }

    public function update(UpdateQuestionRequest $request, Question $question)
    {
        $this->authorize('update', $question);

        $question->update($request->validated());

        return new QuestionResource($question);
    }

    public function destroy(Question $question)
    {
        $this->authorize('delete', $question);

        if ($question->answers()->exists() || $question->quizAttemptAnswers()->exists()) {
            return response()->json([
                'message' => "Can't delete a question with existing student answers. Archive it instead.",
            ], 409);
        }

        $question->delete();

        return response()->noContent();
    }
}
