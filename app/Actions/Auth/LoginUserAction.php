<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\JwtService;
use App\Services\MfaService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginUserAction
{
    public function __construct(
        private readonly JwtService $jwtService,
        private readonly MfaService $mfa
    ) {}

    /**
     * Login user and return tokens
     *
     * @param  array{email: string, password: string, mfa_code?: string|null}  $data
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     *
     * @throws ValidationException
     */
    public function execute(array $data): array
    {
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->password_hash || ! Hash::check($data['password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->mfa_enabled && ! $this->mfa->isValid($user, $data['mfa_code'] ?? null)) {
            throw ValidationException::withMessages([
                'mfa_code' => ['A valid MFA code is required.'],
            ]);
        }

        return $this->jwtService->openSession($user);
    }
}
