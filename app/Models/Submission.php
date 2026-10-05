<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'student_id',
        'group_id',
        'group_members_snapshot',
        'active_version_id',
        'total_score',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'status' => SubmissionStatus::class,
            'group_members_snapshot' => 'array',
            'total_score' => 'float',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function activeVersion(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmissionVersion::class, 'active_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AssignmentSubmissionVersion::class)->orderBy('version_number');
    }

    public function rubricGrade(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RubricGrade::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    public function scopeGraded($query)
    {
        return $query->where('status', 'graded');
    }

    public function scopeReleased($query)
    {
        return $query->where('status', 'released');
    }
}
