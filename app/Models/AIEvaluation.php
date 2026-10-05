<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class AIEvaluation extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'ai_evaluations';

    protected $fillable = [
        'legacy_ai_grading_log_id',
        'answer_id',
        'prompt_sent',
        'raw_response',
        'model_used',
        'score_proposed',
        'feedback_proposed',
        'confidence_score',
        'latency_ms',
        'input_tokens',
        'output_tokens'
    ];

    protected $casts = [
        'raw_response' => 'array',
        'score_proposed' => 'decimal:2',
        'confidence_score' => 'decimal:4',
    ];

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class);
    }
}
