<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RubricGradeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'rubric_grade_id',
        'criterion_id',
        'level_id',
        'criterion_name',
        'level_name',
        'criterion_weight',
        'points_awarded',
        'feedback',
    ];

    protected function casts(): array
    {
        return [
            'criterion_weight' => 'float',
            'points_awarded' => 'float',
        ];
    }

    public function rubricGrade(): BelongsTo
    {
        return $this->belongsTo(RubricGrade::class);
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(RubricCriterion::class, 'criterion_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(RubricLevel::class, 'level_id');
    }
}
