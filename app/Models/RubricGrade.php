<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RubricGrade extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'submission_version_id',
        'rubric_id',
        'total_score',
        'graded_by',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'float',
            'graded_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmissionVersion::class, 'submission_version_id');
    }

    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RubricGradeItem::class);
    }
}
