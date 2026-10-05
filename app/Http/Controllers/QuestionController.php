<?php

namespace App\Http\Controllers;

use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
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

        return view('dashboard.teacher.question-bank', compact('topic', 'questions'));
    }

    public function create(Topic $topic)
    {
        $this->authorize('create', [Question::class, $topic]);

        return view('dashboard.teacher.edit-question', compact('topic'));
    }

    public function store(Request $request, Topic $topic)
    {
        $this->authorize('create', [Question::class, $topic]);

        $validated = $request->validate([
            'type' => 'required|string|in:mcq,true_false,short_answer,essay',
            'prompt' => 'required|string',
            'options' => 'nullable|array',
            'correct_option' => 'nullable|string',
            'model_answer' => 'nullable|string',
            'rubric' => 'nullable|array',
            'points' => 'required|integer|min:1',
            'difficulty' => 'nullable|string|in:easy,medium,hard',
        ]);

        $validated['topic_id'] = $topic->id;
        $validated['created_by'] = $request->user()->id;
        $validated['source'] = QuestionSource::Manual->value;
        $validated['status'] = QuestionStatus::Approved->value;

        $question = Question::create($validated);

        return redirect()->route('topics.questions.index', $topic);
    }

    public function show(Question $question)
    {
        $this->authorize('view', $question);

        return new QuestionResource($question);
    }

    public function edit(Question $question)
    {
        $this->authorize('update', $question);

        return view('dashboard.teacher.edit-question', compact('question'));
    }

    public function update(Request $request, Question $question)
    {
        $this->authorize('update', $question);

        $validated = $request->validate([
            'type' => 'required|string|in:mcq,true_false,short_answer,essay',
            'prompt' => 'required|string',
            'options' => 'nullable|array',
            'correct_option' => 'nullable|string',
            'model_answer' => 'nullable|string',
            'rubric' => 'nullable|array',
            'points' => 'required|integer|min:1',
            'difficulty' => 'nullable|string|in:easy,medium,hard',
        ]);

        $question->update($validated);

        return redirect()->route('questions.show', $question);
    }

    public function destroy(Question $question)
    {
        $this->authorize('delete', $question);

        $question->delete();

        return redirect()->route('questions.index');
    }
}
