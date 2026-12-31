<?php

namespace App\Support;

class Drawing
{
    /**
     * Read the drawing sent by a phone, without the exact position
     *
     * Older versions of the app send the coordinates of the place next to its
     * city: only the city and the country are kept.
     *
     * @return array<string, mixed>|null
     */
    public static function fromPhone(string $json): ?array
    {
        $drawing = json_decode($json, true);

        if (is_array($drawing) && is_array($drawing['location'] ?? null)) {
            unset($drawing['location']['latitude'], $drawing['location']['longitude']);
        }

        return is_array($drawing) ? $drawing : null;
    }
}
