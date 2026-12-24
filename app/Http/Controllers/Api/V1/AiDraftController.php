<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\ApproveAiDraftRequest;
use App\Http\Controllers\FormRequests\RejectAiDraftRequest;
use App\Http\Resources\AiQuestionDraftResource;
use App\Http\Resources\QuestionResource;
use App\Models\AiQuestionDraft;
use App\Models\Topic;
use App\Policies\AiQuestionDraftPolicy;
use App\Services\AiDraftService;
use Illuminate\Http\Request;

class AiDraftController extends Controller
{
    public function __construct(protected AiDraftService $aiDraftService) {}

    public function index(Request $request, Topic $topic)
    {
        $this->authorize('update', $topic->course);

        $drafts = $topic->aiQuestionDrafts()
            ->with('reviewer', 'approver')
            ->latest()
            ->get();

        return AiQuestionDraftResource::collection($drafts);
    }

    public function show(AiQuestionDraft $draft): AiQuestionDraftResource
    {
        $this->authorize('view', $draft);

        return new AiQuestionDraftResource($draft->load('reviewer', 'approver'));
    }

    public function approve(ApproveAiDraftRequest $request, AiQuestionDraft $draft)
    {
        $this->authorize(AiQuestionDraftPolicy::APPROVE, $draft);

        $topic = $draft->topic;

        $question = $this->aiDraftService->approve($topic, $draft, $request->user()->id);

        return (new QuestionResource($question))
            ->response()
            ->setStatusCode(201);
    }

    public function reject(RejectAiDraftRequest $request, AiQuestionDraft $draft)
    {
        $this->authorize(AiQuestionDraftPolicy::REJECT, $draft);

        $validated = $request->validated();

        $topic = $draft->topic;

        $this->aiDraftService->reject($topic, $draft, $validated['reason'], $request->user()->id);

        return response()->json([
            'message' => 'Draft rejected.',
            'id' => $draft->id,
            'review_status' => $draft->review_status->value,
        ]);
    }
}
