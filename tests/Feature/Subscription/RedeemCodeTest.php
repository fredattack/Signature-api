<?php

namespace Tests\Feature\Subscription;

use App\Models\InvitationCode;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RedeemCodeTest extends TestCase
{
    use RefreshDatabase;

    /** @return TestResponse<JsonResponse> */
    private function redeem(User $user, mixed $code): TestResponse
    {
        return $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->postJson('/api/v1/subscription/code', ['code' => $code]);
    }

    public function test_a_code_opens_one_month_and_shows_as_used(): void
    {
        $this->travelTo('2027-01-31 12:00:00');
        $user = User::factory()->create();
        $code = InvitationCode::firstOrFail();

        $this->redeem($user, $code->code)
            ->assertOk()
            ->assertJsonPath('data.is_premium', true)
            ->assertJsonPath('data.premium_expires_at', '2027-02-28T12:00:00+00:00');

        $this->getJson('/api/v1/me')->assertJsonPath('data.premium_expires_at', '2027-02-28T12:00:00+00:00');

        $code->refresh();
        $this->assertSame((string) $user->id, $code->redeemed_by);

        config(['invitations.password' => 'only for the tests']);
        $this->withToken('only for the tests')->getJson('/api/v1/invitations')
            ->assertJsonPath('data.0.used_at', now()->toIso8601String())
            ->assertJsonMissingPath('data.0.redeemed_by');

        // The team cannot give it again
        $this->patchJson("/api/v1/invitations/{$code->id}", ['used' => false])
            ->assertJsonPath('data.used_at', now()->toIso8601String());
    }

    public function test_it_may_be_typed_in_small_letters_with_spaces(): void
    {
        $code = InvitationCode::firstOrFail()->code;

        $this->redeem(User::factory()->create(), ' '.strtolower(substr($code, 0, 4)).'-'.substr($code, 4).' ')->assertOk();
    }

    public function test_a_code_works_once(): void
    {
        $code = InvitationCode::firstOrFail()->code;
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->redeem($first, $code)->assertOk();
        $this->redeem($second, $code)->assertStatus(422)->assertJsonPath('code', 'code_used');
        $this->assertFalse($second->refresh()->is_premium);

        // The same fan, whose phone lost the answer: nothing more, nothing less
        $until = $first->refresh()->premium_expires_at;
        $this->travel(1)->hours();
        $this->redeem($first, $code)->assertOk();
        $this->assertEquals($until, $first->refresh()->premium_expires_at);

        // Once the month is over, it opens nothing any more
        $this->travel(2)->months();
        $this->redeem($first, $code)->assertStatus(422)->assertJsonPath('code', 'code_used');
    }

    public function test_a_code_marked_by_hand_when_given_away_still_works(): void
    {
        $code = InvitationCode::firstOrFail();
        $code->update(['used_at' => $given = now()->subDays(3)->startOfSecond()]);

        $this->redeem(User::factory()->create(), $code->code)->assertOk();
        $this->assertEquals($given, $code->refresh()->used_at);
    }

    public function test_an_unknown_code_is_refused(): void
    {
        $user = User::factory()->create();

        $this->redeem($user, 'NOTACODE')->assertStatus(422)->assertJsonPath('code', 'code_unknown');
        $this->redeem($user, '')->assertJsonValidationErrors('code');
        $this->redeem($user, ['x'])->assertJsonValidationErrors('code');
        $this->assertFalse($user->refresh()->is_premium);
    }

    public function test_the_code_is_kept_when_signidol_plus_is_already_open(): void
    {
        $user = User::factory()->create(['is_premium' => true, 'premium_expires_at' => now()->addWeek()]);
        $code = InvitationCode::firstOrFail();

        $this->redeem($user, $code->code)->assertStatus(422)->assertJsonPath('code', 'already_plus');
        $this->assertNull($code->refresh()->redeemed_at);

        $this->travel(8)->days();
        $this->redeem($user, $code->code)->assertOk();
    }

    public function test_a_deleted_account_does_not_give_its_code_back(): void
    {
        $code = InvitationCode::firstOrFail();
        $user = User::factory()->create();
        $this->redeem($user, $code->code)->assertOk();
        $user->forceDelete();

        $this->redeem(User::factory()->create(), $code->code)->assertJsonPath('code', 'code_used');
    }

    public function test_an_account_is_needed_and_guesses_are_slowed_down(): void
    {
        $this->postJson('/api/v1/subscription/code', ['code' => 'NOTACODE'])->assertUnauthorized();

        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->redeem($user, 'NOTACODE')->assertStatus(422);
        }
        $this->redeem($user, 'NOTACODE')->assertStatus(429);
        $this->redeem(User::factory()->create(), 'NOTACODE')->assertStatus(422);
    }
}
