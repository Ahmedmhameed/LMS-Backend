<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RubricLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'criterion_id',
        'name',
        'description',
        'points',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'float',
            'position' => 'integer',
        ];
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(RubricCriterion::class, 'criterion_id');
    }
}
