<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Read a setting value, decoding the stored JSON payload.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();

        return $row ? json_decode($row->value, true) : $default;
    }

    /**
     * Persist a setting value as JSON (handles scalars, arrays and enums).
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], [
            'value' => json_encode($value),
        ]);
    }
}
