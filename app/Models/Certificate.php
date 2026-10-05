<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'certificate_number',
        'student_id',
        'course_id',
        'completion_id',
        'student_name_snapshot',
        'course_name_snapshot',
        'issued_at',
        'status',
        'revoked_at',
        'revocation_reason',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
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

    public function completion(): BelongsTo
    {
        return $this->belongsTo(CourseCompletion::class, 'completion_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
