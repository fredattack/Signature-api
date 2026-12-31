<?php

namespace Tests\Feature\Invitation;

use App\Models\InvitationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationCodeTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'only for the tests';

    protected function setUp(): void
    {
        parent::setUp();

        config(['invitations.password' => self::PASSWORD]);
    }

    public function test_fifty_different_codes_are_ready(): void
    {
        $codes = $this->withToken(self::PASSWORD)
            ->getJson('/api/v1/invitations')
            ->assertOk()
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('data.0.used_at', null)
            ->json('data.*.code');

        $this->assertCount(50, array_unique($codes));
        $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{12}$/', $codes[0]);
    }

    public function test_a_code_can_be_marked_as_used_then_freed(): void
    {
        $this->freezeSecond();
        $id = InvitationCode::firstOrFail()->id;

        $this->withToken(self::PASSWORD)
            ->patchJson("/api/v1/invitations/{$id}", ['used' => true])
            ->assertOk()
            ->assertJsonPath('data.used_at', now()->toIso8601String());

        $this->assertSame(1, InvitationCode::whereNotNull('used_at')->count());

        $this->withToken(self::PASSWORD)
            ->patchJson("/api/v1/invitations/{$id}", ['used' => false])
            ->assertOk()
            ->assertJsonPath('data.used_at', null);
    }

    public function test_marking_twice_keeps_the_first_date(): void
    {
        $code = InvitationCode::firstOrFail();
        $code->update(['used_at' => $first = now()->subDay()->startOfSecond()]);

        $this->withToken(self::PASSWORD)
            ->patchJson("/api/v1/invitations/{$code->id}", ['used' => true])
            ->assertJsonPath('data.used_at', $first->toIso8601String());
    }

    public function test_the_new_state_is_required(): void
    {
        $this->withToken(self::PASSWORD)
            ->patchJson('/api/v1/invitations/'.InvitationCode::firstOrFail()->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors('used');
    }

    public function test_nothing_is_shown_without_the_right_password(): void
    {
        $id = InvitationCode::firstOrFail()->id;

        $this->getJson('/api/v1/invitations')->assertUnauthorized()->assertJsonMissingPath('data');
        $this->withToken('wrong')->getJson('/api/v1/invitations')->assertUnauthorized()->assertJsonMissingPath('data');
        $this->withToken('wrong')->patchJson("/api/v1/invitations/{$id}", ['used' => true])->assertUnauthorized();

        $this->assertSame(0, InvitationCode::whereNotNull('used_at')->count());
    }

    public function test_wrong_passwords_are_slowed_down(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->withToken('wrong')->getJson('/api/v1/invitations')->assertUnauthorized();
        }

        $this->withToken(self::PASSWORD)->getJson('/api/v1/invitations')->assertStatus(429);

        $this->travel(61)->seconds();
        $this->withToken(self::PASSWORD)->getJson('/api/v1/invitations')->assertOk();
    }

    public function test_the_list_is_closed_when_no_password_is_set(): void
    {
        config(['invitations.password' => null]);

        $this->getJson('/api/v1/invitations')->assertNotFound();
        $this->withToken('')->getJson('/api/v1/invitations')->assertNotFound();
    }

    public function test_the_landing_page_may_change_a_code_from_another_domain(): void
    {
        $this->withHeaders([
            'Origin' => 'https://example.com',
            'Access-Control-Request-Method' => 'PATCH',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])
            ->options('/api/v1/invitations/1')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }
}
