<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'topic_id',
        'created_by',
        'type',
        'prompt',
        'options',
        'correct_option',
        'model_answer',
        'rubric',
        'points',
        'difficulty',
        'source',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'rubric' => 'array',
            'type' => QuestionType::class,
            'source' => QuestionSource::class,
            'status' => QuestionStatus::class,
            'difficulty' => Difficulty::class,
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): BelongsToMany
    {
        return $this->belongsToMany(Assignment::class, 'assignment_question')
            ->withPivot('order', 'points_override')
            ->withCasts(['points_override' => 'float']);
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'quiz_question');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function quizAttemptAnswers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'question_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
