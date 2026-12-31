<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $post_id
 * @property string $profile_id
 * @property Carbon|null $created_at
 */
class FanClap extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = ['post_id', 'profile_id'];
}
