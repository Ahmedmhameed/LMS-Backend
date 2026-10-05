<?php

namespace App\Enums;

use Illuminate\Support\Collection;

enum ExtractionStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labels(): Collection
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => ucfirst($case->value)]);
    }
}
