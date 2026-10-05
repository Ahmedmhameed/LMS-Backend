<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssignmentSubmissionVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'version_number',
        'submission_text',
        'submitted_at',
        'is_late',
        'late_duration_minutes',
        'applied_penalty_points',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'is_late' => 'boolean',
            'late_duration_minutes' => 'integer',
            'applied_penalty_points' => 'float',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(AssignmentSubmissionFile::class, 'submission_version_id');
    }

    public function rubricGrade(): HasOne
    {
        return $this->hasOne(RubricGrade::class, 'submission_version_id');
    }
}
