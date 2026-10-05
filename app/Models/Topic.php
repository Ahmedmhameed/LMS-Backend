<?php

namespace App\Models;

use App\Enums\ExtractionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'title',
        'curriculum_text',
        'curriculum_file_path',
        'extraction_status',
        'extraction_error',
    ];

    protected function casts(): array
    {
        return [
            'extraction_status' => ExtractionStatus::class,
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function aiQuestionDrafts(): HasMany
    {
        return $this->hasMany(AiQuestionDraft::class);
    }
}
