<?php

namespace Tests\Feature\Auth;

use App\Models\OauthProvider;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginWithProviderTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUERS = [
        'apple' => 'https://appleid.apple.com',
        'google' => 'https://accounts.google.com',
    ];

    private string $privateKey = '';

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $this->privateKey);
        $rsa = openssl_pkey_get_details($key)['rsa'];

        Http::fake(['*' => Http::response(['keys' => [[
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'kid' => 'test',
            'n' => JWT::urlsafeB64Encode($rsa['n']),
            'e' => JWT::urlsafeB64Encode($rsa['e']),
        ]]])]);
        config(['services.apple.audiences' => ['our-app'], 'services.google.audiences' => ['our-app']]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function providers(): array
    {
        return ['apple' => ['apple'], 'google' => ['google']];
    }

    #[DataProvider('providers')]
    public function test_a_new_person_gets_an_account_and_finds_it_again(string $provider): void
    {
        $this->login($provider)->assertOk()->assertJsonPath('data.user.email', 'test@example.com');
        // Apple only gives the address the first time
        $this->login($provider, ['email' => null])->assertOk();

        $this->assertSame(1, User::count());
        $this->assertSame(1, OauthProvider::where('provider', $provider)->count());
    }

    public function test_the_owner_of_the_address_takes_over_the_account_made_with_it(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);
        $user->sessions()->create(['refresh_token' => 'open', 'expires_at' => now()->addDay()]);

        $this->login('google')->assertOk()->assertJsonPath('data.user.id', (string) $user->id);

        $this->assertNull($user->refresh()->password_hash);
        $this->assertSame(1, $user->sessions()->count());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function refusedClaims(): array
    {
        return [
            'meant for another app' => [['aud' => 'other-app']],
            'from another issuer' => [['iss' => 'https://example.com']],
            'expired' => [['exp' => 1]],
            'address not verified' => [['email_verified' => 'false']],
        ];
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    #[DataProvider('refusedClaims')]
    public function test_a_token_with_wrong_claims_is_refused(array $claims): void
    {
        $this->login('google', $claims)->assertStatus(422)->assertJsonValidationErrors(['identity_token']);

        $this->assertDatabaseEmpty('users');
    }

    public function test_a_token_that_the_provider_did_not_sign_is_refused(): void
    {
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $this->privateKey);

        $this->login('apple')->assertStatus(422);
        $this->postJson('/api/v1/auth/oauth/apple', ['identity_token' => 'a.b.c'])->assertStatus(422);
        $this->postJson('/api/v1/auth/oauth/google', [])->assertStatus(422);

        $this->assertDatabaseEmpty('users');
    }

    public function test_the_door_stays_closed_until_an_app_is_declared(): void
    {
        config(['services.google.audiences' => []]);

        $this->login('google')->assertStatus(422);
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function login(string $provider, array $claims = []): TestResponse
    {
        $token = JWT::encode(array_filter([
            'sub' => 'person-1',
            'iss' => self::ISSUERS[$provider],
            'aud' => 'our-app',
            'exp' => time() + 600,
            'email' => 'test@example.com',
            'email_verified' => true,
            ...$claims,
        ], fn ($claim) => $claim !== null), $this->privateKey, 'RS256', 'test');

        return $this->postJson("/api/v1/auth/oauth/{$provider}", ['identity_token' => $token]);
    }
}
