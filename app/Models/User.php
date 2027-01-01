<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $id
 * @property string|null $email
 * @property string|null $password_hash
 * @property string|null $first_name
 * @property string|null $last_name
 * @property bool $is_premium
 * @property Carbon|null $premium_expires_at
 * @property bool $mfa_enabled
 * @property string|null $mfa_secret
 * @property string|null $locale
 * @property string|null $timezone
 * @property string|null $avatar_url
 * @property Carbon|null $fan_birth_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class User extends Authenticatable
{
    use HasFactory, HasRoles, HasUuids, Notifiable, SoftDeletes;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'password_hash',
        'first_name',
        'last_name',
        'is_premium',
        'premium_expires_at',
        'mfa_enabled',
        'mfa_secret',
        'locale',
        'timezone',
        'avatar_url',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password_hash',
        'mfa_secret',
        'remember_token',
        'fan_birth_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_premium' => 'boolean',
            'premium_expires_at' => 'datetime',
            'mfa_enabled' => 'boolean',
            'fan_birth_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Those with signIdol+ now: the same rule as CheckPremiumAccessAction
     *
     * @param  Builder<User>  $query
     */
    public function scopeWithPlus(Builder $query): void
    {
        $query->where('is_premium', true)->where('premium_expires_at', '>', now());
    }

    /**
     * @return HasMany<Signature>
     */
    public function signatures(): HasMany
    {
        return $this->hasMany(Signature::class);
    }

    /**
     * @return HasOne<Subscription>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latest();
    }

    /**
     * @return HasMany<OauthProvider>
     */
    public function oauthProviders(): HasMany
    {
        return $this->hasMany(OauthProvider::class);
    }

    /**
     * @return HasMany<Session>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }
}
