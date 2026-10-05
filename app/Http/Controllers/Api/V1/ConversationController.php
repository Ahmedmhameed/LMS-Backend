<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\Message;
use App\Models\User;
use App\Services\Messaging\MessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConversationController extends Controller
{
    public function __construct(
        protected MessagingService $messagingService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $conversations = $this->messagingService->getConversationsForUser($user, 15);

        return response()->json($conversations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $sender = $request->user();
        $recipient = User::findOrFail($validated['recipient_id']);
        $course = ! empty($validated['course_id']) ? Course::find($validated['course_id']) : null;

        $conversation = $this->messagingService->startDirectConversation($sender, $recipient, $course);

        return response()->json([
            'data' => $conversation->load(['participants.user', 'course']),
            'message' => 'Conversation created.',
        ], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        return response()->json([
            'data' => $conversation->load(['participants.user', 'course']),
        ]);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        $messages = $this->messagingService->getMessages($conversation, $request->user(), 25);

        return response()->json($messages);
    }

    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('sendMessage', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message = $this->messagingService->sendMessage($conversation, $request->user(), $validated['body']);

        return response()->json([
            'data' => $message->load('sender'),
            'message' => 'Message sent.',
        ], 201);
    }

    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        $this->messagingService->markAsRead($conversation, $request->user());

        return response()->json([
            'message' => 'Conversation marked as read.',
        ]);
    }

    public function deleteMessage(Request $request, Message $message): JsonResponse
    {
        Gate::authorize('deleteMessage', [Conversation::class, $message]);

        $message->delete();

        return response()->json([
            'message' => 'Message deleted.',
        ]);
    }
}
