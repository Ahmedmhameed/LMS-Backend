<?php

namespace App\Models;

use App\Enums\AiGradingMode;
use App\Enums\AssignmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'teacher_id',
        'title',
        'description',
        'due_at',
        'ai_grading_mode',
        'status',
        'allow_late',
        'grace_period_minutes',
        'late_penalty_type',
        'late_penalty_value',
        'penalty_period_minutes',
        'maximum_late_minutes',
        'max_attempts',
        'allow_resubmission',
        'resubmission_after_grading',
        'grading_policy',
        'is_group_assignment',
        'allowed_file_types',
        'max_file_size_mb',
        'max_files_count',
        'rubric_id',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'status' => AssignmentStatus::class,
            'ai_grading_mode' => AiGradingMode::class,
            'allow_late' => 'boolean',
            'grace_period_minutes' => 'integer',
            'late_penalty_value' => 'float',
            'penalty_period_minutes' => 'integer',
            'maximum_late_minutes' => 'integer',
            'max_attempts' => 'integer',
            'allow_resubmission' => 'boolean',
            'resubmission_after_grading' => 'boolean',
            'is_group_assignment' => 'boolean',
            'allowed_file_types' => 'array',
            'max_file_size_mb' => 'integer',
            'max_files_count' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class);
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(AssignmentExtension::class);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'assignment_question')
            ->withPivot('order', 'points_override')
            ->withCasts(['points_override' => 'float'])
            ->orderBy('assignment_question.order');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }
}
