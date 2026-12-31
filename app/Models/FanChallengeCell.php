<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $entry_id
 * @property string $post_id
 * @property int $position
 * @property FanPost $post
 * @property FanChallengeEntry $entry
 */
class FanChallengeCell extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['entry_id', 'post_id', 'position'];

    /**
     * @return BelongsTo<FanPost, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(FanPost::class, 'post_id');
    }

    /**
     * @return BelongsTo<FanChallengeEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(FanChallengeEntry::class, 'entry_id');
    }
}
