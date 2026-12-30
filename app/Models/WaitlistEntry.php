<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * @property string $id
 * @property string $email
 * @property string $locale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class WaitlistEntry extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'locale',
    ];

    /**
     * The link to leave the waitlist, to put in every mail sent to it.
     * The signature leaves the host out, which differs behind a proxy.
     */
    public function leaveUrl(): string
    {
        return url(URL::signedRoute('waitlist.leave', ['entry' => $this->id], absolute: false));
    }
}
