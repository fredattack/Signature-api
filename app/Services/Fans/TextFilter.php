<?php

namespace App\Services\Fans;

use Illuminate\Support\Str;

/** First filter of what the fans write, before anyone else can read it. */
class TextFilter
{
    /** An address, a phone number or a link has no place in public. */
    private const PRIVATE_DATA = '/(https?:|www\.|\S+@\S+\.\S+|(?:\+|\b0)\d(?:[\s.\/-]?\d){7,})/iu';

    public function accepts(?string $text): bool
    {
        if ($text === null || $text === '') {
            return true;
        }

        if (preg_match(self::PRIVATE_DATA, $text) === 1) {
            return false;
        }

        /** @var array<int, string> $refused */
        $refused = config('fans.refused_words');
        $plain = Str::lower(Str::ascii($text));
        $words = preg_split('/[^a-z0-9]+/', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        // "p.u.t.e" and "p u t e" are read as one word too
        $spelled = preg_match_all('/\b(?:[a-z0-9][\s._*-]){2,}[a-z0-9]\b/', $plain, $found)
            ? array_map(fn (string $word) => (string) preg_replace('/[^a-z0-9]/', '', $word), $found[0])
            : [];

        return array_intersect([...$words, ...$spelled], $refused) === [];
    }
}
