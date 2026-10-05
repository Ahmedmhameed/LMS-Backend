<?php

namespace App\Services\Messaging;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Course;
use App\Models\Message;
use App\Models\User;
use App\Notifications\MentionNotification;
use App\Notifications\NewMessageNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MessagingService
{
    public function __construct(
        protected BlockService $blockService
    ) {}

    public function startDirectConversation(User $sender, User $recipient, ?Course $course = null): Conversation
    {
        if ($sender->id === $recipient->id) {
            abort(422, 'Cannot start a conversation with yourself.');
        }

        // Blocking check
        if ($this->blockService->isBlockedEitherWay($sender, $recipient)) {
            abort(403, 'Messaging between these users is blocked.');
        }

        // Relationship validation
        $isAuthorizedRelationship = $this->validateRelationship($sender, $recipient, $course);
        if (! $isAuthorizedRelationship && ! $sender->hasRole('admin')) {
            abort(403, 'You are not authorized to start a direct message with this user.');
        }

        // Check for existing direct conversation between sender and recipient
        $existing = Conversation::where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $sender->id))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $recipient->id))
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($sender, $recipient, $course) {
            $conversation = Conversation::create([
                'course_id' => $course?->id,
                'type' => 'direct',
                'created_by' => $sender->id,
            ]);

            ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $sender->id,
                'joined_at' => now(),
                'last_read_at' => now(),
            ]);

            ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $recipient->id,
                'joined_at' => now(),
            ]);

            return $conversation;
        });
    }

    public function sendMessage(Conversation $conversation, User $sender, string $body): Message
    {
        // Verify sender is participant
        $isParticipant = $conversation->participants()->where('user_id', $sender->id)->exists();
        if (! $isParticipant && ! $sender->hasRole('admin')) {
            abort(403, 'You are not a participant in this conversation.');
        }

        // Blocking check for direct conversations
        if ($conversation->type === 'direct') {
            $otherParticipantUserIds = $conversation->participants()
                ->where('user_id', '!=', $sender->id)
                ->pluck('user_id');

            foreach ($otherParticipantUserIds as $otherUserId) {
                $otherUser = User::find($otherUserId);
                if ($otherUser && $this->blockService->isBlockedEitherWay($sender, $otherUser)) {
                    abort(403, 'Messaging between these users is blocked.');
                }
            }
        }

        return DB::transaction(function () use ($conversation, $sender, $body) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            // Update sender last_read_at & conversation timestamp
            $conversation->touch();
            $conversation->participants()
                ->where('user_id', $sender->id)
                ->update(['last_read_at' => now()]);

            // Notify other participants
            $otherParticipants = $conversation->participants()
                ->where('user_id', '!=', $sender->id)
                ->with('user')
                ->get();

            foreach ($otherParticipants as $participant) {
                $participant->user->notify(new NewMessageNotification($message));
            }

            // Parse mentions within conversation participants
            $this->parseAndNotifyMentions($body, $sender, $conversation, $message->id);

            activity()
                ->performedOn($message)
                ->causedBy($sender)
                ->inLog('ENGAGEMENT')
                ->log('message_sent');

            return $message;
        });
    }

    public function getConversationsForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return Conversation::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with(['participants.user', 'course', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->latest('updated_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getMessages(Conversation $conversation, User $user, int $perPage = 25): LengthAwarePaginator
    {
        $isParticipant = $conversation->participants()->where('user_id', $user->id)->exists();
        if (! $isParticipant && ! $user->hasRole('admin')) {
            abort(403, 'You do not have access to this conversation.');
        }

        return Message::query()
            ->where('conversation_id', $conversation->id)
            ->with('sender')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function markAsRead(Conversation $conversation, User $user): void
    {
        $participant = $conversation->participants()->where('user_id', $user->id)->firstOrFail();
        $participant->update(['last_read_at' => now()]);
    }

    public function getUnreadCount(User $user): int
    {
        $participantRows = ConversationParticipant::where('user_id', $user->id)->get();
        if ($participantRows->isEmpty()) {
            return 0;
        }

        $unreadCount = 0;
        foreach ($participantRows as $p) {
            $query = Message::where('conversation_id', $p->conversation_id)
                ->where('sender_id', '!=', $user->id);

            if ($p->last_read_at) {
                $query->where('created_at', '>', $p->last_read_at);
            }

            if ($query->exists()) {
                $unreadCount++;
            }
        }

        return $unreadCount;
    }

    public function validateRelationship(User $sender, User $recipient, ?Course $course = null): bool
    {
        if ($course) {
            $senderBelongs = $course->teacher_id === $sender->id || $course->students()->where('users.id', $sender->id)->exists();
            $recipientBelongs = $course->teacher_id === $recipient->id || $course->students()->where('users.id', $recipient->id)->exists();

            return $senderBelongs && $recipientBelongs;
        }

        // Shared course check
        $senderCourseIds = DB::table('course_user')->where('user_id', $sender->id)->pluck('course_id')
            ->merge(DB::table('courses')->where('teacher_id', $sender->id)->pluck('id'));

        $recipientCourseIds = DB::table('course_user')->where('user_id', $recipient->id)->pluck('course_id')
            ->merge(DB::table('courses')->where('teacher_id', $recipient->id)->pluck('id'));

        $sharedCourses = $senderCourseIds->intersect($recipientCourseIds);
        if ($sharedCourses->isNotEmpty()) {
            return true;
        }

        // Shared group check
        $senderGroupIds = DB::table('group_members')->where('user_id', $sender->id)->pluck('group_id');
        $recipientGroupIds = DB::table('group_members')->where('user_id', $recipient->id)->pluck('group_id');

        return $senderGroupIds->intersect($recipientGroupIds)->isNotEmpty();
    }

    private function parseAndNotifyMentions(string $body, User $sender, Conversation $conversation, int $messageId): void
    {
        preg_match_all('/@([a-zA-Z0-9_.\-]+)/', $body, $matches);
        if (empty($matches[1])) {
            return;
        }

        $handles = array_unique($matches[1]);
        $participantUserIds = $conversation->participants()->pluck('user_id');

        $users = User::whereIn('id', $participantUserIds)
            ->where(function ($q) use ($handles) {
                $q->whereIn('name', $handles)
                    ->orWhereIn('email', $handles);
            })
            ->where('id', '!=', $sender->id)
            ->get();

        foreach ($users as $user) {
            $user->notify(new MentionNotification($sender, 'conversation message', 'Direct Message', "/conversations/{$conversation->id}", $messageId));
        }
    }

    public function searchMessagingEligibleUsers(User $user, string $query, int $perPage = 15): LengthAwarePaginator
    {
        $term = '%' . $query . '%';

        $queryBuilder = User::query()
            ->where('id', '!=', $user->id)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('email', 'like', $term);
            });

        // Exclude users blocked in either direction
        $blockedUserIds = DB::table('user_blocks')
            ->where('blocker_id', $user->id)
            ->pluck('blocked_id')
            ->merge(
                DB::table('user_blocks')
                    ->where('blocked_id', $user->id)
                    ->pluck('blocker_id')
            )
            ->unique();

        if ($blockedUserIds->isNotEmpty()) {
            $queryBuilder->whereNotIn('id', $blockedUserIds);
        }

        if (! $user->hasRole('admin')) {
            $senderCourseIds = DB::table('course_user')->where('user_id', $user->id)->pluck('course_id')
                ->merge(DB::table('courses')->where('teacher_id', $user->id)->pluck('id'))
                ->unique();

            $senderGroupIds = DB::table('group_members')->where('user_id', $user->id)->pluck('group_id');

            $queryBuilder->where(function ($q) use ($senderCourseIds, $senderGroupIds) {
                $q->whereHas('enrolledCourses', function ($courseQuery) use ($senderCourseIds) {
                    $courseQuery->whereIn('courses.id', $senderCourseIds);
                })
                ->orWhereHas('courses', function ($courseQuery) use ($senderCourseIds) {
                    $courseQuery->whereIn('courses.id', $senderCourseIds);
                })
                ->orWhereHas('groups', function ($groupQuery) use ($senderGroupIds) {
                    $groupQuery->whereIn('groups.id', $senderGroupIds);
                });
            });
        }

        return $queryBuilder
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }
}
