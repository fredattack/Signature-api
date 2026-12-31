<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $blocker_id
 * @property string $blocked_id
 * @property Carbon|null $created_at
 * @property FanProfile $blocked
 */
class FanBlock extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['blocker_id', 'blocked_id'];

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function blocked(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'blocked_id');
    }
}
