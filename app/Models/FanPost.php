<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A signed selfie shown to the other fans. It has its own copy of the picture:
 * what was checked does not change when the fan retouches the original.
 *
 * @property string $id
 * @property string $profile_id
 * @property string $signature_id
 * @property string $star_name
 * @property string $star_key
 * @property string|null $city
 * @property string|null $phrase
 * @property string $image_path
 * @property int $image_width
 * @property int $image_height
 * @property PostStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property FanProfile $profile
 * @property Collection<int, FanGroup> $groups
 * @property int|null $claps_count
 * @property bool|null $is_clapped
 * @property bool|null $is_wished
 */
class FanPost extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'profile_id',
        'signature_id',
        'star_name',
        'star_key',
        'city',
        'phrase',
        'image_path',
        'image_width',
        'image_height',
        'status',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /**
     * The only door to the posts of others. Checked at each reading, so that a
     * block, a suspension or a change of audience counts at once.
     *
     * @param  Builder<FanPost>  $query
     */
    public function scopeVisibleTo(Builder $query, FanProfile $viewer): void
    {
        $query->where(fn (Builder $either) => $either
            ->where('fan_posts.profile_id', $viewer->id)
            ->orWhere(fn (Builder $others) => $others
                ->where('fan_posts.status', PostStatus::Visible)
                ->whereIn('fan_posts.profile_id', FanProfile::query()->meetableBy($viewer)->select('id'))
                ->where(fn (Builder $shown) => $shown
                    ->whereIn('fan_posts.profile_id', FanProfile::query()->openToAll()->select('id'))
                    ->orWhereIn('fan_posts.profile_id', FanLink::where('requester_id', $viewer->id)
                        ->whereNotNull('accepted_at')
                        ->select('owner_id')))));
    }

    /**
     * What a tile shows, for the one who looks
     *
     * @param  Builder<FanPost>  $query
     */
    public function scopeForDisplay(Builder $query, FanProfile $viewer): void
    {
        $query->with(['profile', 'groups' => fn ($groups) => $groups->whereNull('hidden_at')])
            ->withCount('claps')
            ->withExists([
                'claps as is_clapped' => fn (Builder $claps) => $claps->where('profile_id', $viewer->id),
            ])
            ->addSelect(['is_wished' => FanWish::selectRaw('1')
                ->where('profile_id', $viewer->id)
                ->whereColumn('fan_wishes.star_key', 'fan_posts.star_key')
                ->limit(1)]);
    }

    /**
     * @return BelongsTo<FanProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(FanProfile::class, 'profile_id');
    }

    /**
     * @return BelongsToMany<FanGroup, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(FanGroup::class, 'fan_group_post', 'post_id', 'group_id');
    }

    /**
     * @return HasMany<FanClap, $this>
     */
    public function claps(): HasMany
    {
        return $this->hasMany(FanClap::class, 'post_id');
    }
}
