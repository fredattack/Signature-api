<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property Carbon|null $used_at
 * @property Carbon|null $redeemed_at
 * @property string|null $redeemed_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class InvitationCode extends Model
{
    /** Without the letters and digits that look alike: 0 and O, 1, I and L. */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const LENGTH = 12;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'used_at',
        'redeemed_at',
        'redeemed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['used_at' => 'datetime', 'redeemed_at' => 'datetime'];
    }

    /**
     * A new code, that nobody can guess
     */
    public static function draw(): string
    {
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }
}
