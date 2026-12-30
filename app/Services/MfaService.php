<?php

namespace App\Services;

use App\Models\User;
use OTPHP\TOTP;

class MfaService
{
    public function isValid(User $user, ?string $code): bool
    {
        return $user->mfa_secret
            && $code
            && TOTP::createFromSecret($user->mfa_secret)->verify($code);
    }
}
