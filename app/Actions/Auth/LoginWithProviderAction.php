<?php

namespace App\Actions\Auth;

use App\Models\OauthProvider;
use App\Models\User;
use App\Services\IdentityTokenService;
use App\Services\JwtService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class LoginWithProviderAction
{
    protected const PROVIDER = '';

    public function __construct(
        private readonly JwtService $jwtService,
        private readonly IdentityTokenService $identityTokens
    ) {}

    /**
     * Login, or register, with the identity token of a provider
     *
     * @param  array{identity_token: string}  $data
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     *
     * @throws ValidationException
     */
    public function execute(array $data): array
    {
        $identity = $this->identityTokens->verify(static::PROVIDER, $data['identity_token']);

        if (! $identity) {
            throw ValidationException::withMessages([
                'identity_token' => ['Invalid identity token.'],
            ]);
        }

        return DB::transaction(fn (): array => $this->jwtService->openSession($this->findOrCreateUser($identity)));
    }

    /**
     * @param  array{sub: string, email: string|null, email_verified: bool}  $identity
     */
    private function findOrCreateUser(array $identity): User
    {
        $link = OauthProvider::where('provider', static::PROVIDER)
            ->where('provider_user_id', $identity['sub'])
            ->first();

        if ($link?->user) {
            return $link->user;
        }

        // Only an address checked by the provider can open an existing account
        if (! $identity['email'] || ! $identity['email_verified']) {
            throw ValidationException::withMessages([
                'identity_token' => ['A verified email address is required.'],
            ]);
        }

        $user = User::firstOrCreate(['email' => $identity['email']]);

        // Whoever chose the password never proved that the address was theirs
        if (! $user->wasRecentlyCreated) {
            $user->update(['password_hash' => null]);
            $this->jwtService->revokeAllUserSessions($user);
        }

        OauthProvider::create([
            'user_id' => $user->id,
            'provider' => static::PROVIDER,
            'provider_user_id' => $identity['sub'],
        ]);

        return $user->refresh();
    }
}
