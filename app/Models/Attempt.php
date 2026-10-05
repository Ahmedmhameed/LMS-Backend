<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Builder;

class Attempt extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'legacy_submission_version_id',
        'legacy_quiz_attempt_id',
        'assessment_id',
        'student_id',
        'group_id',
        'attempt_number',
        'status',
        'is_released',
        'started_at',
        'submitted_at',
        'expires_at',
        'total_score',
        'total_score_override',
        'applied_penalty_points',
        'group_members_snapshot'
    ];

    protected $casts = [
        'is_released' => 'boolean',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'expires_at' => 'datetime',
        'total_score' => 'decimal:2',
        'total_score_override' => 'decimal:2',
        'applied_penalty_points' => 'decimal:2',
        'group_members_snapshot' => 'array',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * Canonical StudentResultVisible Predicate
     */
    public function isStudentResultVisible(): bool
    {
        return $this->assessment && 
               $this->assessment->status === 'published' && 
               $this->is_released &&
               $this->isScored();
    }

    /**
     * Check if this attempt is considered a "ScoredAttempt"
     */
    public function isScored(): bool
    {
        if (is_null($this->total_score)) {
            return false;
        }

        if (!in_array($this->status, ['graded', 'released', 'expired'])) {
            return false;
        }

        // Must not have pending or unscored answers
        $hasPendingAnswers = $this->answers()->where(function ($query) {
            $query->where('status', 'pending_ai')
                  ->orWhereNull('final_score');
        })->exists();

        return !$hasPendingAnswers;
    }

    /**
     * Scope for ScoredAttempt predicate
     */
    public function scopeScored(Builder $query): void
    {
        $query->whereNotNull('total_score')
              ->whereIn('status', ['graded', 'released', 'expired'])
              ->whereDoesntHave('answers', function ($q) {
                  $q->where('status', 'pending_ai')
                    ->orWhereNull('final_score');
              });
    }

    /**
     * Scope for latest attempt ordering
     */
    public function scopeLatestAttempt(Builder $query): void
    {
        $query->scored()
              ->orderByDesc('submitted_at')
              ->orderByDesc('attempt_number');
    }
}
