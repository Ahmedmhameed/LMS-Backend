<?php

namespace App\Services\Discussion;

use App\Models\Course;
use App\Models\Forum;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Models\User;
use App\Notifications\ForumReplyNotification;
use App\Notifications\MentionNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ForumService
{
    public function createThread(Forum $forum, User $author, array $data): ForumThread
    {
        $thread = ForumThread::create([
            'forum_id' => $forum->id,
            'author_id' => $author->id,
            'title' => $data['title'],
            'body' => $data['body'],
            'status' => 'open',
            'is_pinned' => $data['is_pinned'] ?? false,
        ]);

        $this->parseAndNotifyMentions($thread->body, $author, $forum->course, 'discussion thread', $thread->title, "/threads/{$thread->id}", $thread->id);

        activity()
            ->performedOn($thread)
            ->causedBy($author)
            ->inLog('ENGAGEMENT')
            ->log('thread_created');

        return $thread;
    }

    public function replyToThread(ForumThread $thread, User $author, string $body): ForumPost
    {
        if ($thread->is_locked || $thread->status === 'archived') {
            abort(422, 'Cannot reply to a locked or archived thread.');
        }

        $post = ForumPost::create([
            'thread_id' => $thread->id,
            'author_id' => $author->id,
            'body' => $body,
        ]);

        // Notify thread author if different
        if ($thread->author_id !== $author->id) {
            $thread->author->notify(new ForumReplyNotification($post));
        }

        $this->parseAndNotifyMentions($body, $author, $thread->forum->course, 'forum reply', $thread->title, "/threads/{$thread->id}", $post->id);

        activity()
            ->performedOn($post)
            ->causedBy($author)
            ->inLog('ENGAGEMENT')
            ->log('reply_created');

        return $post;
    }

    public function lockThread(ForumThread $thread, User $actor): ForumThread
    {
        $thread->update(['is_locked' => true, 'status' => 'locked']);

        activity()
            ->performedOn($thread)
            ->causedBy($actor)
            ->inLog('CONTENT')
            ->log('thread_locked');

        return $thread;
    }

    public function unlockThread(ForumThread $thread, User $actor): ForumThread
    {
        $thread->update(['is_locked' => false, 'status' => 'open']);

        activity()
            ->performedOn($thread)
            ->causedBy($actor)
            ->inLog('CONTENT')
            ->log('thread_unlocked');

        return $thread;
    }

    public function archiveThread(ForumThread $thread, User $actor): ForumThread
    {
        $thread->update(['is_locked' => true, 'status' => 'archived']);

        activity()
            ->performedOn($thread)
            ->causedBy($actor)
            ->inLog('CONTENT')
            ->log('thread_archived');

        return $thread;
    }

    public function searchThreads(Course $course, User $user, string $query, int $perPage = 15): LengthAwarePaginator
    {
        return ForumThread::query()
            ->whereHas('forum', function ($fQ) use ($course) {
                $fQ->where('course_id', $course->id);
            })
            ->where(function ($q) use ($query) {
                $q->where('title', 'LIKE', "%{$query}%")
                    ->orWhere('body', 'LIKE', "%{$query}%");
            })
            ->with(['author', 'forum'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function parseAndNotifyMentions(
        string $text,
        User $author,
        Course $course,
        string $contextType,
        string $contextTitle,
        string $url,
        ?int $contextId = null
    ): void {
        // Regex for @[Name](id) or @username or @email or @name
        preg_match_all('/@([a-zA-Z0-9_.\-]+)/', $text, $matches);

        if (empty($matches[1])) {
            return;
        }

        $handles = array_unique($matches[1]);
        $enrolledUserIds = $course->students()->pluck('users.id')
            ->push($course->teacher_id)
            ->unique();

        $users = User::whereIn('id', $enrolledUserIds)
            ->where(function ($q) use ($handles) {
                $q->whereIn('name', $handles)
                    ->orWhereIn('email', $handles);
            })
            ->where('id', '!=', $author->id)
            ->get();

        foreach ($users as $user) {
            $user->notify(new MentionNotification($author, $contextType, $contextTitle, $url, $contextId));
        }
    }
}
