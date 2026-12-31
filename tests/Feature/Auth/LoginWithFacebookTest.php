<?php

namespace Tests\Feature\Auth;

use App\Models\OauthProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** What Facebook adds to LoginWithTiktokTest, which covers the shared steps */
class LoginWithFacebookTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFIER = 'a-secret-that-only-the-phone-knows-0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.facebook.key' => 'our-id', 'services.facebook.secret' => 'our-secret']);
        $this->facebookAnswers(['access_token' => 'their-token'], ['id' => 'person-1']);
    }

    public function test_the_browser_is_sent_to_facebook_and_asks_for_no_address(): void
    {
        $url = $this->start()->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://www.facebook.com/', $url);
        $this->assertStringContainsString('client_id=our-id', $url);
        $this->assertStringContainsString('scope=public_profile&', $url);
        $this->assertStringContainsString(urlencode('/api/v1/auth/oauth/facebook/callback'), $url);
        $this->assertStringNotContainsString('our-secret', $url);
    }

    public function test_the_answer_goes_back_to_the_app(): void
    {
        $this->get('/api/v1/auth/oauth/facebook/callback?code=abc&state=xyz')
            ->assertRedirect('signidol://facebook?code=abc&state=xyz');
        $this->get('/api/v1/auth/oauth/facebook/callback?error=access_denied&error_reason=user_denied&state=xyz')
            ->assertRedirect('signidol://facebook?error=refused');
    }

    public function test_a_new_person_gets_an_account_and_finds_it_again(): void
    {
        $id = $this->login()->assertOk()->assertJsonPath('data.user.email', null)->json('data.user.id');
        $this->login()->assertOk()->assertJsonPath('data.user.id', $id);

        $this->assertSame(1, User::count());
        $this->assertSame(1, OauthProvider::where('provider', 'facebook')->count());
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['code'] === 'abc'
            && $request['client_secret'] === 'our-secret');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer their-token')
            && $request['appsecret_proof'] === hash_hmac('sha256', 'their-token', 'our-secret'));
    }

    public function test_the_same_identifier_at_tiktok_is_someone_else(): void
    {
        $other = User::create(['email' => null]);
        OauthProvider::create(['user_id' => $other->id, 'provider' => 'tiktok', 'provider_user_id' => 'person-1']);

        $this->assertNotSame($other->id, $this->login()->assertOk()->json('data.user.id'));
    }

    public function test_an_error_of_facebook_opens_nothing(): void
    {
        $this->facebookAnswers(['error' => ['code' => 100]], ['id' => 'person-1'], 400);
        $this->login()->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->facebookAnswers(['access_token' => 'their-token'], ['error' => ['code' => 190]]);
        $this->login()->assertUnprocessable();

        $this->assertSame(0, User::count());
    }

    public function test_a_state_made_for_tiktok_is_refused(): void
    {
        config(['services.tiktok.key' => 'our-key', 'services.tiktok.secret' => 'our-secret']);

        $this->login(['state' => $this->state('tiktok')])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_it_stays_closed_without_the_keys(): void
    {
        $state = $this->state();
        config(['services.facebook.secret' => null]);

        $this->start()->assertNotFound();
        $this->login(['state' => $state])->assertUnprocessable();
    }

    public function test_an_unknown_provider_does_not_exist(): void
    {
        $this->start('myspace')->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $token
     * @param  array<string, mixed>  $person
     */
    private function facebookAnswers(array $token, array $person, int $status = 200): void
    {
        Http::swap(new Factory);
        Http::fake([
            'graph.facebook.com/*/oauth/access_token' => Http::response($token, $status),
            'graph.facebook.com/*/me*' => Http::response($person),
        ]);
    }

    private function start(string $provider = 'facebook'): TestResponse
    {
        return $this->get("/api/v1/auth/oauth/{$provider}/start?challenge=".hash('sha256', self::VERIFIER));
    }

    private function state(string $provider = 'facebook'): string
    {
        $url = (string) $this->start($provider)->headers->get('Location');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return (string) $query['state'];
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function login(array $changes = []): TestResponse
    {
        return $this->postJson('/api/v1/auth/oauth/facebook', [
            'code' => 'abc',
            'state' => $changes['state'] ?? $this->state(),
            'verifier' => self::VERIFIER,
            ...$changes,
        ]);
    }
}
