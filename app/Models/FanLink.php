<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $requester_id
 * @property string $owner_id
 * @property Carbon|null $accepted_at
 * @property FanProfile $requester
 * @property FanProfile $owner
 */
class FanLink extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['requester_id', 'owner_id', 'accepted_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'requester_id');
    }

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'owner_id');
    }
}
