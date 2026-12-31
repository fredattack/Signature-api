<?php

namespace App\Support;

/** What a fan types, searched as it is. To use with: like ? escape '!' */
class Like
{
    public static function escape(string $text): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
    }
}
