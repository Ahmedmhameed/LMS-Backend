<?php

namespace App\Http\Resources;

use App\Models\ForumThread;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ForumThread
 */
class ForumThreadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'forum_id' => $this->forum_id,
            'author_id' => $this->author_id,
            'author_name' => $this->author?->name ?? 'User',
            'title' => $this->title,
            'body' => $this->body,
            'is_pinned' => $this->is_pinned,
            'is_locked' => $this->is_locked,
            'posts_count' => $this->posts_count ?? ($this->relationLoaded('posts') ? $this->posts->count() : $this->posts()->count()),
            'latest_post_at' => $this->latest_post_at ?? $this->posts()->latest()->value('created_at')?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
