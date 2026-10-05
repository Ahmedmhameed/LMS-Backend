<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateQuestionsJob;
use App\Models\Topic;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiQuestionGenerationController extends Controller
{
    public function create(Topic $topic)
    {
        $this->authorize('requestAiGeneration', $topic);

        return view('dashboard.teacher.ai-generate', compact('topic'));
    }

    public function store(Request $request, Topic $topic)
    {
        $this->authorize('requestAiGeneration', $topic);

        $validated = $request->validate([
            'count' => 'required|integer|min:1|max:20',
            'types' => 'required|array|min:1',
            'types.*' => 'string|in:mcq,true_false,short_answer,essay',
            'difficulty' => 'required|string|in:easy,medium,hard',
        ]);

        $batchId = (string) Str::uuid();

        $options = new GenerationOptions(
            count: $validated['count'],
            types: $validated['types'],
            difficulty: $validated['difficulty'],
            batchId: $batchId,
        );

        activity()
            ->causedBy(auth()->user())
            ->performedOn($topic)
            ->useLog('CONTENT')
            ->withProperties([
                'count' => $validated['count'],
                'types' => $validated['types'],
                'difficulty' => $validated['difficulty'],
            ])
            ->log('ai_questions_generated');

        GenerateQuestionsJob::dispatch($topic, $options);

        return redirect()->route('topics.ai-questions.review', $topic)
            ->with('status', 'AI questions are being generated...');
    }
}
