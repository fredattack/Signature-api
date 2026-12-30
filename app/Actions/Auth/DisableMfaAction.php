<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\MfaService;
use Illuminate\Validation\ValidationException;

class DisableMfaAction
{
    public function __construct(
        private readonly MfaService $mfa
    ) {}

    /**
     * Disable MFA for user
     *
     * @param  array{code: string}  $data
     * @return array{message: string}
     *
     * @throws ValidationException
     */
    public function execute(User $user, array $data): array
    {
        if (! $user->mfa_enabled) {
            throw ValidationException::withMessages([
                'mfa' => ['MFA is not enabled for this user.'],
            ]);
        }

        if (! $this->mfa->isValid($user, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => ['Invalid MFA code.'],
            ]);
        }

        // Disable MFA and clear secret
        $user->update([
            'mfa_enabled' => false,
            'mfa_secret' => null,
        ]);

        return [
            'message' => 'MFA has been disabled successfully.',
        ];
    }
}
