<?php

namespace Tests\Feature\Fans;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Testing\TestResponse;

class ProfileTest extends FansTestCase
{
    /**
     * @param  array<string, mixed>  $data
     */
    private function create(array $data): TestResponse
    {
        return $this->withToken(app(JwtService::class)->generateAccessToken(User::factory()->create()))
            ->postJson('/api/v1/fans/profile', ['username' => 'ines.live', 'birth_date' => '1990-05-01', ...$data]);
    }

    public function test_nothing_answers_while_the_tab_is_off(): void
    {
        $fan = $this->fan('ines');
        config(['fans.enabled' => false]);

        $this->getJson('/api/v1/fans/switch')->assertOk()->assertExactJson(['data' => ['is_open' => false]]);
        $this->as($fan)->getJson('/api/v1/fans/posts')->assertNotFound();
        $this->as($fan)->getJson('/api/v1/fans/profile')->assertNotFound();
    }

    public function test_an_adult_is_open_to_all_until_they_choose_otherwise(): void
    {
        $this->create([])->assertCreated()
            ->assertJsonPath('data.is_minor', false)
            ->assertJsonPath('data.audience', 'everyone')
            ->assertJsonPath('data.is_searchable', true)
            ->assertJsonPath('data.has_accepted_rules', false);
    }

    public function test_a_minor_is_private_and_cannot_open_up(): void
    {
        $this->create(['birth_date' => today()->subYears(18)->addDay()->toDateString()])->assertCreated()
            ->assertJsonPath('data.is_minor', true)
            ->assertJsonPath('data.audience', 'accepted')
            ->assertJsonPath('data.is_searchable', false);

        $minor = $this->minor('noah');
        $this->as($minor)->patchJson('/api/v1/fans/profile', ['audience' => 'everyone'])->assertJsonValidationErrors('audience');
        $this->as($minor)->patchJson('/api/v1/fans/profile', ['is_searchable' => true])->assertJsonValidationErrors('is_searchable');
    }

    public function test_the_eighteenth_birthday_makes_an_adult(): void
    {
        $this->create(['birth_date' => today()->subYears(18)->toDateString()])
            ->assertCreated()->assertJsonPath('data.is_minor', false);
    }

    public function test_nobody_under_thirteen(): void
    {
        $this->create(['birth_date' => today()->subYears(13)->addDay()->toDateString()])->assertJsonValidationErrors('birth_date');
        $this->create(['birth_date' => today()->subYears(13)->toDateString()])->assertCreated();
    }

    public function test_the_birth_date_never_changes_nor_shows(): void
    {
        $minor = $this->minor('noah');
        $this->as($minor)->patchJson('/api/v1/fans/profile', ['birth_date' => '1980-01-01'])
            ->assertOk()->assertJsonMissingPath('data.birth_date');

        $this->assertTrue($minor->refresh()->isMinor());
    }

    public function test_a_pseudo_is_unique_and_clean(): void
    {
        $this->fan('ines.live');
        $this->create(['username' => 'INES.live'])->assertJsonValidationErrors('username');
        $this->create(['username' => 'le_connard'])->assertJsonValidationErrors('username');
        $this->create(['username' => 'a b'])->assertJsonValidationErrors('username');
    }

    public function test_a_pasted_address_becomes_a_pseudo(): void
    {
        $this->as($this->fan('ines'))
            ->patchJson('/api/v1/fans/profile', ['instagram' => 'https://www.instagram.com/Ines.Live/', 'tiktok' => '@ines'])
            ->assertOk()->assertJsonPath('data.instagram', 'ines.live')->assertJsonPath('data.tiktok', 'ines');
    }

    public function test_a_profile_is_needed_to_see_the_feed(): void
    {
        $this->withToken(app(JwtService::class)->generateAccessToken(User::factory()->create()))
            ->getJson('/api/v1/fans/posts')->assertForbidden()->assertJsonPath('code', 'profile_required');
    }
}
