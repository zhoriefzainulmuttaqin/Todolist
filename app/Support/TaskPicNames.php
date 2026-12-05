<?php

namespace App\Support;

use Illuminate\Support\Str;

class TaskPicNames
{
    /** @return list<string> */
    public static function split(?string $value): array
    {
        $parts = preg_split('/(?:[,;]|\R)\s*(?:dan\s+)?|\s+(?:dan|&)\s+/u', $value ?? '') ?: [];

        return collect($parts)->map(Str::squish(...))
            ->reject(fn (string $name): bool => $name === '' || in_array(self::key($name), ['tim terkait', 'pihak terkait'], true))
            ->unique(self::key(...))->values()->all();
    }

    public static function key(string $name): string
    {
        return Str::lower(Str::squish($name));
    }
}
