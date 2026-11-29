<?php

namespace App\Support;

final class CsvCell
{
    public static function safe(string $value): string
    {
        // Preserve the text. Tabs and carriage returns are themselves unsafe prefixes.
        return preg_match('/\A[^\S\t\r]*[=+@\-\t\r]/u', $value) === 1 ? "'".$value : $value;
    }
}
