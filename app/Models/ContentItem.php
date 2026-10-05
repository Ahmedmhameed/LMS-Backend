<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ContentItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'legacy_topic_id',
        'legacy_lesson_id',
        'legacy_resource_id',
        'course_id',
        'module_id',
        'title',
        'body_text',
        'file_path',
        'status',
        'metadata',
        'type'
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
