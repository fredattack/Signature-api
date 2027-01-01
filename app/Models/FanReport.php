<?php

namespace App\Models;

use App\Enums\ReportReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string|null $reporter_id
 * @property string|null $profile_id
 * @property string|null $post_id
 * @property string|null $group_id
 * @property ReportReason $reason
 * @property string|null $details
 * @property string|null $decision
 * @property Carbon|null $closed_at
 * @property Carbon|null $created_at
 * @property FanProfile|null $reporter
 * @property FanProfile|null $profile
 * @property FanPost|null $post
 * @property FanGroup|null $group
 */
class FanReport extends Model
{
    use HasUuids, MassPrunable;

    /**
     * A report leaves a year after its decision; an open one stays.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('closed_at', '<', now()->subYear());
    }

    /**
     * @var array<int, string>
     */
    protected $fillable = ['reporter_id', 'profile_id', 'post_id', 'group_id', 'reason', 'details', 'decision', 'closed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'reporter_id');
    }

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'profile_id');
    }

    /**
     * @return BelongsTo<FanPost, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(FanPost::class, 'post_id');
    }

    /**
     * @return BelongsTo<FanGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(FanGroup::class, 'group_id');
    }
}
