<?php

namespace App\Support;

use Illuminate\Support\Str;

/** One star whatever the way each fan writes their name. */
class StarName
{
    public static function key(string $name): string
    {
        $key = Str::slug($name);

        // A name in another alphabet leaves nothing once in plain letters
        return Str::limit($key !== '' ? $key : mb_strtolower(trim($name)), 100, '');
    }
}
