<?php

namespace App\Models;

use App\Enums\GradedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttemptAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_attempt_id',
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
    ];

    protected function casts(): array
    {
        return [
            'ai_score' => 'float',
            'ai_confidence' => 'float',
            'teacher_score' => 'float',
            'final_score' => 'float',
            'graded_by' => GradedBy::class,
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
