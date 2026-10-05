<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGradingLog extends Model
{
    protected $fillable = [
        'answer_id',
        'prompt_sent',
        'raw_response',
        'model_used',
        'latency_ms',
        'input_tokens',
        'output_tokens',
    ];

    protected $casts = [
        'raw_response' => 'array',
        'latency_ms' => 'integer',
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
    ];

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class);
    }
}
