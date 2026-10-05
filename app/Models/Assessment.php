<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Assessment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'legacy_assignment_id',
        'legacy_quiz_id',
        'course_id',
        'module_id',
        'title',
        'description',
        'assessment_type',
        'status',
        'due_at',
        'available_from',
        'available_until',
        'duration_minutes',
        'max_attempts',
        'passing_score_percent',
        'grading_policy',
        'allow_late',
        'late_penalty_type',
        'late_penalty_value',
        'is_group_assignment',
        'shuffle_questions',
        'auto_release'
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'allow_late' => 'boolean',
        'is_group_assignment' => 'boolean',
        'shuffle_questions' => 'boolean',
        'auto_release' => 'boolean',
        'passing_score_percent' => 'decimal:2',
        'late_penalty_value' => 'decimal:2',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }
}
