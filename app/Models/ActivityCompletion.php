<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityCompletion extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'course_id',
        'completable_type',
        'completable_id',
        'status',
        'completed_at',
        'is_manual',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'is_manual' => 'boolean',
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

    public function completable(): MorphTo
    {
        return $this->morphTo();
    }
}
