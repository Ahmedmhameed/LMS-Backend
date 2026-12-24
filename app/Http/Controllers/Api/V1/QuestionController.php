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
use Illuminate\Database\Eloquent\Builder;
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

        $query = Question::with('topic')->whereHas('topic', fn ($topic) => $topic->where('course_id', $course->id));
        if (! $request->user()->can('update', $course)) {
            $this->limitToPublishedAssessments($query, $course, $assignmentId, $quizId);
        }
        $questions = $query->latest()->get();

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

        $query = $topic->questions()->with('topic');
        if (! $request->user()->can('update', $topic->course)) {
            $this->limitToPublishedAssessments($query->getQuery(), $topic->course);
        }

        $questions = $query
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

    private function limitToPublishedAssessments(Builder $query, Course $course, mixed $assignmentId = null, mixed $quizId = null): void
    {
        $query->where(function (Builder $questions) use ($course, $assignmentId, $quizId): void {
            if ($quizId === null || $assignmentId !== null) {
                $questions->whereHas('assignments', fn (Builder $assignments) => $assignments
                    ->where('assignments.course_id', $course->id)
                    ->where('assignments.status', 'published')
                    ->when($assignmentId !== null, fn (Builder $selected) => $selected->where('assignments.id', $assignmentId)));
            }
            if ($assignmentId === null) {
                $questions->orWhereHas('quizzes', fn (Builder $quizzes) => $quizzes
                    ->where('quizzes.course_id', $course->id)
                    ->where('quizzes.status', 'published')
                    ->when($quizId !== null, fn (Builder $selected) => $selected->where('quizzes.id', $quizId)));
            }
        });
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
