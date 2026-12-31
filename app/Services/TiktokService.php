<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Sign-in with TikTok, in the browser of the phone.
 *
 * The app sends the hash of a secret that it keeps. The hash travels in the
 * signed state, and only the app that knows the secret can use the code.
 */
class TiktokService
{
    private const STATE_LIFETIME = 600;

    public function isOpen(): bool
    {
        return config('services.tiktok.key') && config('services.tiktok.secret');
    }

    public function authorizeUrl(string $challenge): string
    {
        return config('services.tiktok.authorize_url').'?'.http_build_query([
            'client_key' => config('services.tiktok.key'),
            'scope' => 'user.info.basic',
            'response_type' => 'code',
            'redirect_uri' => $this->callbackUrl(),
            'state' => $this->sign($challenge, now()->getTimestamp() + self::STATE_LIFETIME),
        ]);
    }

    /**
     * Address of the app, with what TikTok answered
     */
    public function appUrl(?string $code, ?string $state): string
    {
        $answer = $code && $state ? ['code' => $code, 'state' => $state] : ['error' => 'refused'];

        return config('services.tiktok.app_url').'?'.http_build_query($answer);
    }

    /**
     * Identifier of the person at TikTok, or null when anything is wrong
     *
     * @throws ConnectionException
     */
    public function openId(string $code, string $state, string $verifier): ?string
    {
        if (! $this->isOpen() || ! $this->isStateOf($state, $verifier)) {
            return null;
        }

        $response = Http::asForm()->timeout(10)->post((string) config('services.tiktok.token_url'), [
            'client_key' => config('services.tiktok.key'),
            'client_secret' => config('services.tiktok.secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->callbackUrl(),
        ]);
        // TikTok can answer 200 with an error
        $openId = $response->successful() ? $response->json('open_id') : null;

        return is_string($openId) && $openId !== '' ? $openId : null;
    }

    private function callbackUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/api/v1/auth/oauth/tiktok/callback';
    }

    private function isStateOf(string $state, string $verifier): bool
    {
        $parts = explode('.', $state);

        if (count($parts) !== 3) {
            return false;
        }

        [$challenge, $expiresAt] = $parts;

        return hash_equals($this->sign($challenge, (int) $expiresAt), $state)
            && (int) $expiresAt >= now()->getTimestamp()
            && hash_equals($challenge, $this->challengeOf($verifier));
    }

    private function challengeOf(string $verifier): string
    {
        return hash('sha256', $verifier);
    }

    private function sign(string $challenge, int $expiresAt): string
    {
        $signature = hash_hmac('sha256', "tiktok.{$challenge}.{$expiresAt}", (string) config('app.key'));

        return "{$challenge}.{$expiresAt}.{$signature}";
    }
}
