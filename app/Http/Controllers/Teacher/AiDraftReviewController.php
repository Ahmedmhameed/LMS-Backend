<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ApproveAiDraftRequest;
use App\Http\Requests\Teacher\RejectAiDraftRequest;
use App\Models\AiQuestionDraft;
use App\Models\Topic;
use App\Policies\AiQuestionDraftPolicy;
use App\Services\AiDraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiDraftReviewController extends Controller
{
    public function __construct(protected AiDraftService $aiDraftService) {}

    public function index(Request $request, Topic $topic)
    {
        $this->authorize('view', $topic);

        $drafts = $topic->aiQuestionDrafts()
            ->with('reviewer', 'approver')
            ->latest()
            ->get();

        $pendingCount = $drafts->where('review_status', 'pending')->count();

        return view('dashboard.teacher.review-ai-drafts', compact('topic', 'drafts', 'pendingCount'));
    }

    public function approve(ApproveAiDraftRequest $request, Topic $topic, AiQuestionDraft $draft): RedirectResponse
    {
        $this->authorize(AiQuestionDraftPolicy::APPROVE, $draft);

        try {
            $this->aiDraftService->approve($topic, $draft, $request->user()->id);

            return back()->with('status', 'Question approved and added to the topic.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to approve draft: '.$e->getMessage());
        }
    }

    public function reject(RejectAiDraftRequest $request, Topic $topic, AiQuestionDraft $draft): RedirectResponse
    {
        $this->authorize(AiQuestionDraftPolicy::REJECT, $draft);

        try {
            $this->aiDraftService->reject($topic, $draft, $request->validated('reason'), $request->user()->id);

            return back()->with('status', 'Draft rejected.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to reject draft: '.$e->getMessage());
        }
    }
}
