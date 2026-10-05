<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'category_id',
        'title',
        'item_type',
        'item_id',
        'max_points',
        'weight_percent',
        'is_hidden',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'max_points' => 'float',
            'weight_percent' => 'float',
            'is_hidden' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GradeCategory::class, 'category_id');
    }

    public function studentGrades(): HasMany
    {
        return $this->hasMany(StudentGrade::class, 'grade_item_id');
    }
}
