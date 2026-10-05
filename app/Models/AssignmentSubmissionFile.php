<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmissionFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_version_id',
        'original_name',
        'stored_name',
        'disk',
        'path',
        'mime_type',
        'size',
        'checksum',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmissionVersion::class, 'submission_version_id');
    }
}
