<?php

namespace App\Models;

use App\Enums\GradedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasOne;

class Answer extends Model
{
    use HasFactory;

    protected $fillable = [
        // Legacy fields
        'submission_id',
        'question_id',
        'answer_text',
        'selected_option',
        'ai_score',
        'ai_feedback',
        'ai_confidence',
        'teacher_score',
        'teacher_feedback',
        'final_score',
        'graded_by',
        'reviewed_by',

        // Canonical fields
        'legacy_assignment_answer_id',
        'legacy_quiz_attempt_answer_id',
        'attempt_id',
        'system_score',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'graded_by' => GradedBy::class,
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    public function aiEvaluation(): HasOne
    {
        return $this->hasOne(AIEvaluation::class);
    }
}
