<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;

/**
 * Sign-in with a provider that opens in the browser of the phone.
 *
 * The app sends the hash of a secret that it keeps. The hash travels in the
 * signed state, and only the app that knows the secret can use the code.
 */
abstract class BrowserLoginService
{
    private const STATE_LIFETIME = 600;

    /** Name of the provider, in the routes, the config and the database */
    abstract public function provider(): string;

    /**
     * What the page of the provider needs, besides the state
     *
     * @return array<string, string>
     */
    abstract protected function authorizeQuery(): array;

    /**
     * Identifier of the person, or null when the provider refuses the code
     *
     * @throws ConnectionException
     */
    abstract protected function identify(string $code): ?string;

    public function isOpen(): bool
    {
        return $this->setting('key') !== '' && $this->setting('secret') !== '';
    }

    public function authorizeUrl(string $challenge): string
    {
        return $this->setting('authorize_url').'?'.http_build_query([
            ...$this->authorizeQuery(),
            'response_type' => 'code',
            'redirect_uri' => $this->callbackUrl(),
            'state' => $this->sign($challenge, now()->getTimestamp() + self::STATE_LIFETIME),
        ]);
    }

    /**
     * Address of the app, with what the provider answered
     */
    public function appUrl(?string $code, ?string $state): string
    {
        $answer = $code && $state ? ['code' => $code, 'state' => $state] : ['error' => 'refused'];

        return $this->setting('app_url').'?'.http_build_query($answer);
    }

    /**
     * Identifier of the person at the provider, or null when anything is wrong
     *
     * @throws ConnectionException
     */
    public function personId(string $code, string $state, string $verifier): ?string
    {
        if (! $this->isOpen() || ! $this->isStateOf($state, $verifier)) {
            return null;
        }

        return $this->identify($code);
    }

    protected function setting(string $name): string
    {
        return (string) config("services.{$this->provider()}.{$name}");
    }

    protected function callbackUrl(): string
    {
        return rtrim((string) config('app.url'), '/')."/api/v1/auth/oauth/{$this->provider()}/callback";
    }

    protected function textOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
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
            && hash_equals($challenge, hash('sha256', $verifier));
    }

    private function sign(string $challenge, int $expiresAt): string
    {
        $signature = hash_hmac('sha256', "{$this->provider()}.{$challenge}.{$expiresAt}", (string) config('app.key'));

        return "{$challenge}.{$expiresAt}.{$signature}";
    }
}
