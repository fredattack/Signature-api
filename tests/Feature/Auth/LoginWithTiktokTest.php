<?php

namespace Tests\Feature\Auth;

use App\Models\OauthProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginWithTiktokTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFIER = 'a-secret-that-only-the-phone-knows-0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tiktok.key' => 'our-key', 'services.tiktok.secret' => 'our-secret']);
        Http::fake(['open.tiktokapis.com/*' => Http::response(['open_id' => 'person-1', 'access_token' => 'x'])]);
    }

    public function test_the_browser_is_sent_to_tiktok_without_the_secret(): void
    {
        $url = $this->start()->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://www.tiktok.com/v2/auth/authorize/?', $url);
        $this->assertStringContainsString('client_key=our-key', $url);
        $this->assertStringContainsString(urlencode('/api/v1/auth/oauth/tiktok/callback'), $url);
        $this->assertStringNotContainsString('our-secret', $url);
    }

    public function test_the_answer_goes_back_to_the_app(): void
    {
        $this->get('/api/v1/auth/oauth/tiktok/callback?code=abc&state=xyz')
            ->assertRedirect('signidol://tiktok?code=abc&state=xyz');
        $this->get('/api/v1/auth/oauth/tiktok/callback?error=access_denied&state=xyz')
            ->assertRedirect('signidol://tiktok?error=refused');
    }

    public function test_a_new_person_gets_an_account_and_finds_it_again(): void
    {
        $id = $this->login()->assertOk()->assertJsonPath('data.user.email', null)->json('data.user.id');
        $this->login()->assertOk()->assertJsonPath('data.user.id', $id);

        $this->assertSame(1, User::count());
        $this->assertSame(1, OauthProvider::where('provider', 'tiktok')->count());
        Http::assertSent(fn ($request) => $request['code'] === 'abc' && $request['client_secret'] === 'our-secret');
    }

    public function test_two_people_without_an_address_have_two_accounts(): void
    {
        $this->login()->assertOk();
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['open_id' => 'person-2'])]);
        $this->login()->assertOk();

        $this->assertSame(2, User::count());
    }

    public function test_the_account_can_be_deleted_without_a_password(): void
    {
        $token = $this->login()->json('data.access_token');

        $this->withToken($token)->deleteJson('/api/v1/me')->assertOk();

        $this->assertSame(0, User::count());
        $this->assertSame(0, OauthProvider::count());
    }

    public function test_a_code_is_refused_without_the_secret_of_the_phone(): void
    {
        $this->login(['verifier' => str_repeat('z', 40)])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_a_state_that_we_did_not_sign_is_refused(): void
    {
        $challenge = hash('sha256', self::VERIFIER);

        $this->login(['state' => $challenge.'.'.(time() + 60).'.'.str_repeat('0', 64)])->assertUnprocessable();
        $this->login(['state' => 'nonsense'])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_a_state_expires(): void
    {
        $state = $this->state();
        $this->travel(11)->minutes();

        $this->login(['state' => $state])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_an_error_of_tiktok_opens_nothing(): void
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['error' => 'invalid_grant'])]);

        $this->login()->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(0, User::count());
    }

    public function test_people_without_an_address_do_not_share_one_limit(): void
    {
        foreach (range(1, 7) as $person) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$person}"])
                ->postJson('/api/v1/auth/oauth/tiktok', [])
                ->assertUnprocessable();
        }
    }

    public function test_it_stays_closed_without_the_keys(): void
    {
        $state = $this->state();
        config(['services.tiktok.secret' => null]);

        $this->start()->assertNotFound();
        $this->login(['state' => $state])->assertUnprocessable();
    }

    private function start(): TestResponse
    {
        return $this->get('/api/v1/auth/oauth/tiktok/start?challenge='.hash('sha256', self::VERIFIER));
    }

    private function state(): string
    {
        parse_str((string) parse_url((string) $this->start()->headers->get('Location'), PHP_URL_QUERY), $query);

        return (string) $query['state'];
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function login(array $changes = []): TestResponse
    {
        return $this->postJson('/api/v1/auth/oauth/tiktok', [
            'code' => 'abc',
            'state' => $changes['state'] ?? $this->state(),
            'verifier' => self::VERIFIER,
            ...$changes,
        ]);
    }
}
