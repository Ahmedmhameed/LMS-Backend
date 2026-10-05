<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\AiQuestionGenerationRequest;
use App\Jobs\GenerateQuestionsJob;
use App\Models\Topic;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Support\Str;

class AiQuestionGenerationController extends Controller
{
    public function store(AiQuestionGenerationRequest $request, Topic $topic)
    {
        $this->authorize('requestAiGeneration', $topic);

        $validated = $request->validated();

        $batchId = (string) Str::uuid();

        $options = new GenerationOptions(
            count: $validated['count'],
            types: $validated['types'],
            difficulty: $validated['difficulty'],
            batchId: $batchId,
        );

        activity()
            ->causedBy($request->user())
            ->performedOn($topic)
            ->useLog('CONTENT')
            ->withProperties([
                'count' => $validated['count'],
                'types' => $validated['types'],
                'difficulty' => $validated['difficulty'],
            ])
            ->log('ai_questions_generated');

        GenerateQuestionsJob::dispatch($topic, $options);

        return response()->json([
            'message' => 'AI questions are being generated.',
        ], 202);
    }
}
