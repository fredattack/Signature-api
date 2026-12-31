<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The bingo of an event.
 *
 * @property string $id
 * @property string $group_id
 * @property array<int, string> $cells
 * @property array<string, string>|null $prize
 * @property array<string, string>|null $rules
 * @property FanGroup $group
 */
class FanChallenge extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['group_id', 'cells', 'prize', 'rules'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['cells' => 'array', 'prize' => 'array', 'rules' => 'array'];
    }

    /** With a prize it is a contest: official rules, and adults only. */
    public function hasPrize(): bool
    {
        return $this->prize !== null;
    }

    /**
     * @return BelongsTo<FanGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(FanGroup::class, 'group_id');
    }

    /**
     * @return HasMany<FanChallengeEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(FanChallengeEntry::class, 'challenge_id');
    }
}
