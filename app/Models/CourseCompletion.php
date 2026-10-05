<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CourseCompletion extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'course_id',
        'completed_at',
        'final_grade_percent',
        'final_letter_grade',
        'requirements_snapshot',
        'certificate_id',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'final_grade_percent' => 'float',
            'requirements_snapshot' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class, 'completion_id');
    }
}
