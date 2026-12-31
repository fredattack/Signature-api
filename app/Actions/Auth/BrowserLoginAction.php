<?php

namespace App\Actions\Auth;

use App\Models\OauthProvider;
use App\Models\User;
use App\Services\BrowserLoginService;
use App\Services\JwtService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BrowserLoginAction
{
    public function __construct(
        private readonly JwtService $jwtService
    ) {}

    /**
     * Login, or register, with the code that the provider gave to the app
     *
     * @param  array{code: string, state: string, verifier: string}  $data
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     *
     * @throws ValidationException
     */
    public function execute(BrowserLoginService $service, array $data): array
    {
        $personId = $service->personId($data['code'], $data['state'], $data['verifier']);

        if (! $personId) {
            throw ValidationException::withMessages(['code' => ['Invalid code.']]);
        }

        return DB::transaction(fn (): array => $this->jwtService->openSession(
            $this->findOrCreateUser($service->provider(), $personId)
        ));
    }

    /**
     * No verified address comes with it: the account is only known by its identifier
     */
    private function findOrCreateUser(string $provider, string $personId): User
    {
        $link = OauthProvider::where('provider', $provider)
            ->where('provider_user_id', $personId)
            ->first();

        if ($link?->user) {
            return $link->user;
        }

        $user = User::create(['email' => null]);
        OauthProvider::create([
            'user_id' => $user->id,
            'provider' => $provider,
            'provider_user_id' => $personId,
        ]);

        return $user->refresh();
    }
}
