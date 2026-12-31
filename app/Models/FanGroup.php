<?php

namespace App\Models;

use App\Enums\GroupKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Selfies gathered around an event, a star, a city or a hashtag.
 *
 * @property string $id
 * @property GroupKind $kind
 * @property string $name
 * @property string $key
 * @property string|null $city
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property string|null $creator_id
 * @property Carbon|null $hidden_at
 * @property FanProfile|null $creator
 * @property FanChallenge|null $challenge
 * @property int|null $posts_count
 * @property int|null $members_count
 * @property bool|null $is_member
 */
class FanGroup extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['kind', 'name', 'key', 'city', 'starts_on', 'ends_on', 'creator_id', 'hidden_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => GroupKind::class,
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'hidden_at' => 'datetime',
        ];
    }

    /** Whether a selfie can join it today. */
    public function takesPosts(): bool
    {
        if ($this->kind !== GroupKind::Event) {
            return $this->kind === GroupKind::Tag;
        }

        return $this->starts_on !== null && $this->ends_on !== null && today()->between(
            $this->starts_on->copy()->subDay(),
            $this->ends_on->copy()->addDays(config()->integer('fans.event_grace_days')),
        );
    }

    /**
     * @param  Builder<FanGroup>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('fan_groups.hidden_at');
    }

    /**
     * Counts only what this fan may see: a star or a city that nobody else
     * published must not tell that a private fan did.
     *
     * @param  Builder<FanGroup>  $query
     */
    public function scopeForDisplay(Builder $query, FanProfile $viewer): void
    {
        $query->open()
            ->with('challenge')
            ->withCount(['members', 'posts' => fn (Builder $posts) => $posts->whereIn('fan_posts.id', FanPost::query()->visibleTo($viewer)->select('fan_posts.id'))])
            ->withExists(['members as is_member' => fn (Builder $members) => $members->whereKey($viewer->id)])
            ->where(fn (Builder $either) => $either
                ->whereIn('kind', [GroupKind::Event, GroupKind::Tag])
                ->orWhereHas('posts', fn (Builder $posts) => $posts->visibleTo($viewer)));
    }

    /**
     * @return BelongsToMany<FanPost, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(FanPost::class, 'fan_group_post', 'group_id', 'post_id');
    }

    /**
     * @return BelongsToMany<FanProfile, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(FanProfile::class, 'fan_group_member', 'group_id', 'profile_id')->withTimestamps();
    }

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'creator_id');
    }

    /**
     * @return HasOne<FanChallenge, $this>
     */
    public function challenge(): HasOne
    {
        return $this->hasOne(FanChallenge::class, 'group_id');
    }
}
