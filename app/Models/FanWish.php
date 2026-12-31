<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $profile_id
 * @property string $star_name
 * @property string $star_key
 * @property string|null $city
 * @property Carbon|null $seen_at
 */
class FanWish extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['profile_id', 'star_name', 'star_key', 'city', 'seen_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seen_at' => 'datetime',
        ];
    }
}
