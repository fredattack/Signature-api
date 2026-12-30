<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Checks the identity tokens of Apple and Google against their public keys.
 */
class IdentityTokenService
{
    /**
     * @return array{sub: string, email: string|null, email_verified: bool}|null
     */
    public function verify(string $provider, string $identityToken): ?array
    {
        /** @var array<int, string> $audiences */
        $audiences = config("services.{$provider}.audiences", []);
        /** @var array<int, string> $issuers */
        $issuers = config("services.{$provider}.issuers", []);

        // Without a declared app, no token can be meant for us
        if ($audiences === []) {
            return null;
        }

        try {
            $claims = (array) JWT::decode(
                $identityToken,
                JWK::parseKeySet($this->publicKeys($provider), 'RS256')
            );
        } catch (Throwable $e) {
            return null;
        }

        if (
            empty($claims['sub'])
            || ! isset($claims['exp'])
            || ! in_array($claims['iss'] ?? null, $issuers, true)
            || ! in_array($claims['aud'] ?? null, $audiences, true)
        ) {
            return null;
        }

        return [
            'sub' => (string) $claims['sub'],
            'email' => isset($claims['email']) ? mb_strtolower((string) $claims['email']) : null,
            // Apple sends this claim as a string or as a boolean
            'email_verified' => filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function publicKeys(string $provider): array
    {
        /** @var array<string, mixed> $keys */
        $keys = Cache::remember(
            "identity-keys-{$provider}",
            now()->addHour(),
            fn () => Http::timeout(5)->get((string) config("services.{$provider}.keys_url"))->throw()->json()
        );

        return $keys;
    }
}
