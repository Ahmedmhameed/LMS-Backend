<?php

namespace App\Models;

use App\Enums\AiGradingMode;
use App\Enums\CourseEnrollmentMode;
use App\Enums\CourseVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property \Illuminate\Support\Carbon|null $published_at
 * @property \Illuminate\Support\Carbon|null $archived_at
 */
class Course extends Model

{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'name',
        'description',
        'ai_grading_mode',
        'status',
        'completion_min_progress_percent',
        'completion_min_grade_percent',
        'certificate_enabled',
        'visibility',
        'enrollment_mode',
    ];

    protected function casts(): array
    {
        return [
            'ai_grading_mode' => AiGradingMode::class,
            'completion_min_progress_percent' => 'float',
            'completion_min_grade_percent' => 'float',
            'certificate_enabled' => 'boolean',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
            'visibility' => CourseVisibility::class,
            'enrollment_mode' => CourseEnrollmentMode::class,
        ];
    }


    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_user')
            ->withPivot(['status', 'enrolled_at', 'completed_at', 'approved_by'])
            ->withTimestamps();
    }

    public function hasActiveEnrollment(User|int $student): bool
    {
        return $this->students()
            ->wherePivot('status', 'active')
            ->whereKey($student instanceof User ? $student->id : $student)
            ->exists();
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('order');
    }

    public function enrollmentCodes(): HasMany
    {
        return $this->hasMany(CourseEnrollmentCode::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function gradeCategories(): HasMany
    {
        return $this->hasMany(GradeCategory::class)->orderBy('order');
    }

    public function gradeItems(): HasMany
    {
        return $this->hasMany(GradeItem::class);
    }

    public function submissions(): HasManyThrough
    {
        return $this->hasManyThrough(Submission::class, Assignment::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class)->latest();
    }

    public function forums(): HasMany
    {
        return $this->hasMany(Forum::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CourseEvent::class);
    }

    public function completions(): HasMany
    {
        return $this->hasMany(ActivityCompletion::class);
    }

    public function courseCompletions(): HasMany
    {
        return $this->hasMany(CourseCompletion::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
