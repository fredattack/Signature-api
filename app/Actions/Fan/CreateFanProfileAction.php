<?php

namespace App\Actions\Fan;

use App\Enums\Audience;
use App\Models\FanProfile;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateFanProfileAction
{
    /**
     * The birth date is given once: changing it later would let a minor out of
     * what protects them. The one of an erased profile is therefore used again.
     *
     * @param  array{username: string, birth_date: string, city?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function execute(User $user, array $data): FanProfile
    {
        if (FanProfile::where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['profile' => ['This account already has a fan profile.']]);
        }

        $profile = new FanProfile([...$data, 'user_id' => $user->id, 'invite_code' => $this->inviteCode()]);

        if ($user->fan_birth_date) {
            $profile->birth_date = $user->fan_birth_date;
        }

        if ($profile->isMinor()) {
            $profile->fill(['audience' => Audience::Accepted, 'is_searchable' => false]);
        }

        $profile->save();

        return $profile;
    }

    /** Easy to read aloud: no letter that looks like a digit. */
    public function inviteCode(): string
    {
        do {
            $code = implode('', array_map(
                fn () => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)],
                range(1, 8)
            ));
        } while (FanProfile::where('invite_code', $code)->exists());

        return $code;
    }
}
