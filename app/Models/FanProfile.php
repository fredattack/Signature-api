<?php

namespace App\Models;

use App\Enums\Audience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What the other fans know of an account. Never its email nor its name.
 *
 * @property string $id
 * @property string $user_id
 * @property string $username
 * @property Carbon $birth_date
 * @property string|null $city
 * @property string|null $instagram
 * @property string|null $tiktok
 * @property string|null $facebook
 * @property bool $is_searchable
 * @property Audience $audience
 * @property string $invite_code
 * @property int|null $rules_version
 * @property Carbon|null $rules_accepted_at
 * @property Carbon|null $suspended_at
 */
class FanProfile extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'username',
        'birth_date',
        'city',
        'instagram',
        'tiktok',
        'facebook',
        'is_searchable',
        'audience',
        'invite_code',
        'rules_version',
        'rules_accepted_at',
        'suspended_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_searchable' => true,
        'audience' => 'everyone',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'is_searchable' => 'boolean',
            'audience' => Audience::class,
            'rules_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    /** Born after this day: still a minor. */
    public static function adultBirthDate(): Carbon
    {
        return today()->subYears(config()->integer('fans.adult_age'));
    }

    public function isMinor(): bool
    {
        return $this->birth_date->gt(self::adultBirthDate());
    }

    public function hasAcceptedRules(): bool
    {
        return $this->rules_version === config('fans.rules_version');
    }

    /**
     * The fans this one may meet: with signIdol+, not suspended, and no block
     * between them. Once signIdol+ ends, a fan and their posts leave the tab at
     * once; nothing is erased, and all of it comes back with signIdol+.
     *
     * @param  Builder<FanProfile>  $query
     */
    public function scopeMeetableBy(Builder $query, self $viewer): void
    {
        $query->whereNull('fan_profiles.suspended_at')
            ->whereIn('fan_profiles.user_id', User::query()->withPlus()->select('id'))
            ->whereNotIn('fan_profiles.id', FanBlock::where('blocker_id', $viewer->id)->select('blocked_id'))
            ->whereNotIn('fan_profiles.id', FanBlock::where('blocked_id', $viewer->id)->select('blocker_id'));
    }

    /**
     * The fans who show their posts to all; never a minor
     *
     * @param  Builder<FanProfile>  $query
     */
    public function scopeOpenToAll(Builder $query): void
    {
        $query->where('audience', Audience::Everyone)
            ->whereDate('birth_date', '<=', self::adultBirthDate());
    }

    /** Whether this fan let the other one see their wall. */
    public function hasAccepted(self $viewer): bool
    {
        return FanLink::where('owner_id', $this->id)
            ->where('requester_id', $viewer->id)
            ->whereNotNull('accepted_at')
            ->exists();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<FanPost, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(FanPost::class, 'profile_id');
    }

    /**
     * @return HasMany<FanWish, $this>
     */
    public function wishes(): HasMany
    {
        return $this->hasMany(FanWish::class, 'profile_id');
    }

    /**
     * @return HasMany<FanNotice, $this>
     */
    public function notices(): HasMany
    {
        return $this->hasMany(FanNotice::class, 'profile_id');
    }
}
