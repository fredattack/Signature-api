<?php

namespace App\Actions\Auth;

use App\Models\OauthProvider;
use App\Models\User;
use App\Services\JwtService;
use App\Services\TiktokService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OauthTiktokAction
{
    private const PROVIDER = 'tiktok';

    public function __construct(
        private readonly JwtService $jwtService,
        private readonly TiktokService $tiktok
    ) {}

    /**
     * Login, or register, with the code that TikTok gave to the app
     *
     * @param  array{code: string, state: string, verifier: string}  $data
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     *
     * @throws ValidationException
     */
    public function execute(array $data): array
    {
        $openId = $this->tiktok->openId($data['code'], $data['state'], $data['verifier']);

        if (! $openId) {
            throw ValidationException::withMessages(['code' => ['Invalid code.']]);
        }

        return DB::transaction(fn (): array => $this->jwtService->openSession($this->findOrCreateUser($openId)));
    }

    /**
     * TikTok gives no address: the account is only known by its identifier
     */
    private function findOrCreateUser(string $openId): User
    {
        $link = OauthProvider::where('provider', self::PROVIDER)
            ->where('provider_user_id', $openId)
            ->first();

        if ($link?->user) {
            return $link->user;
        }

        $user = User::create(['email' => null]);
        OauthProvider::create([
            'user_id' => $user->id,
            'provider' => self::PROVIDER,
            'provider_user_id' => $openId,
        ]);

        return $user->refresh();
    }
}
