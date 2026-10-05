<?php

namespace App\Models;

use App\Enums\AiDraftReviewStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiQuestionDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'topic_id',
        'generation_batch_id',
        'item_index',
        'generated_payload',
        'review_status',
        'reviewed_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'generated_payload' => 'array',
            'review_status' => AiDraftReviewStatus::class,
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
