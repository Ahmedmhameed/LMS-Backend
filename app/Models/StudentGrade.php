<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGrade extends Model
{
    use HasFactory;

    protected $fillable = [
        'grade_item_id',
        'student_id',
        'calculated_score',
        'override_score',
        'override_by',
        'override_reason',
        'override_at',
        'is_released',
    ];

    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'grade_item_id' => 'integer',
            'calculated_score' => 'float',
            'override_score' => 'float',
            'is_released' => 'boolean',
            'override_at' => 'datetime',
        ];
    }

    public function gradeItem(): BelongsTo
    {
        return $this->belongsTo(GradeItem::class, 'grade_item_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function overrider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'override_by');
    }

    public function getEffectiveScoreAttribute(): ?float
    {
        return $this->override_score !== null ? $this->override_score : $this->calculated_score;
    }
}
