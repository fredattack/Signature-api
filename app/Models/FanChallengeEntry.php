<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $challenge_id
 * @property string $profile_id
 * @property Carbon|null $rules_accepted_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $won_at
 * @property Carbon|null $refused_at
 * @property FanChallenge $challenge
 * @property FanProfile $profile
 * @property Collection<int, FanChallengeCell> $cells
 */
class FanChallengeEntry extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['challenge_id', 'profile_id', 'rules_accepted_at', 'completed_at', 'won_at', 'refused_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rules_accepted_at' => 'datetime',
            'completed_at' => 'datetime',
            'won_at' => 'datetime',
            'refused_at' => 'datetime',
        ];
    }

    /** 'playing', 'checking', 'won' or 'refused' */
    public function state(): string
    {
        return match (true) {
            $this->won_at !== null => 'won',
            $this->refused_at !== null => 'refused',
            $this->completed_at !== null => 'checking',
            default => 'playing',
        };
    }

    /**
     * @return BelongsTo<FanChallenge, $this>
     */
    public function challenge(): BelongsTo
    {
        return $this->belongsTo(FanChallenge::class, 'challenge_id');
    }

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'profile_id');
    }

    /**
     * @return HasMany<FanChallengeCell, $this>
     */
    public function cells(): HasMany
    {
        return $this->hasMany(FanChallengeCell::class, 'entry_id')->orderBy('position');
    }
}
