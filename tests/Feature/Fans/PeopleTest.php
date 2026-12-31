<?php

namespace Tests\Feature\Fans;

class PeopleTest extends FansTestCase
{
    public function test_a_fan_is_found_by_any_pseudo(): void
    {
        $me = $this->fan('marcel');
        $this->fan('ines.live', ['instagram' => 'inesphoto', 'tiktok' => 'toktok', 'facebook' => 'ines.dupont']);
        $this->fan('autre');

        foreach (['INES', '@inesph', 'tokt', 'ines.dup'] as $q) {
            $this->as($me)->getJson('/api/v1/fans/people?q='.urlencode($q))->assertJsonPath('data.*.username', ['ines.live']);
        }
        $this->as($me)->getJson('/api/v1/fans/people?q=in')->assertUnprocessable();
        $this->as($me)->getJson('/api/v1/fans/people?q='.urlencode('%%%'))->assertJsonCount(0, 'data');
        $this->as($me)->getJson('/api/v1/fans/people?q=marcel')->assertJsonCount(0, 'data');
    }

    public function test_some_fans_are_never_in_the_search(): void
    {
        $me = $this->fan('marcel');
        $this->minor('zoe_mineure');
        $this->fan('zoe_enfant', ['birth_date' => today()->subYears(16)]);
        $this->fan('zoe_discrete', ['is_searchable' => false]);
        $this->fan('zoe_suspendue', ['suspended_at' => now()]);
        $blocker = $this->fan('zoe_bloque');
        $this->as($blocker)->putJson("/api/v1/fans/blocks/{$me->id}")->assertNoContent();

        $this->as($me)->getJson('/api/v1/fans/people?q=zoe')->assertOk()->assertJsonCount(0, 'data');
        $this->as($me)->getJson("/api/v1/fans/people/{$blocker->id}")->assertNotFound();
        $this->as($me)->putJson("/api/v1/fans/people/{$blocker->id}/access")->assertNotFound();
    }

    public function test_a_minor_gives_their_code_and_can_change_it(): void
    {
        $noah = $this->minor('noah');
        $noah->update(['city' => 'Hannut', 'instagram' => 'noah.h']);
        $me = $this->fan('marcel');

        $this->as($me)->getJson('/api/v1/fans/people/by-code/'.strtolower($noah->invite_code))
            ->assertOk()->assertJsonPath('data.username', 'noah')
            ->assertJsonPath('data.city', null)->assertJsonPath('data.instagram', null);

        $old = $noah->invite_code;
        $this->as($noah)->postJson('/api/v1/fans/profile/invite-code')->assertOk();
        $this->as($me)->getJson("/api/v1/fans/people/by-code/$old")->assertNotFound();
    }

    public function test_a_wall_opens_only_when_its_owner_says_so(): void
    {
        $ines = $this->fan('ines');
        $me = $this->fan('marcel');
        $this->share($ines, 'Maya Bell', ['published_at' => now()->subDay()]);
        $last = $this->share($ines, 'Eddy Volt');
        $wall = "/api/v1/fans/people/{$ines->id}";

        $this->as($me)->getJson($wall)->assertJsonPath('data.access', 'none')->assertJsonPath('data.posts_count', 2);
        $this->as($me)->getJson("$wall/posts")->assertJsonPath('data.*.id', [$last->id]);

        $this->as($me)->putJson("$wall/access")->assertOk()->assertJsonPath('data.access', 'asked');
        $this->as($me)->getJson("$wall/posts")->assertJsonCount(1, 'data');
        // Nobody can accept their own request
        $this->as($me)->putJson("/api/v1/fans/access/{$ines->id}")->assertNotFound();

        $this->as($ines)->getJson('/api/v1/fans/profile')->assertJsonPath('data.pending_requests', 1);
        $this->as($ines)->getJson('/api/v1/fans/access')->assertJsonPath('data.requests.*.username', ['marcel']);
        $this->as($ines)->putJson("/api/v1/fans/access/{$me->id}")->assertNoContent();

        $this->as($me)->getJson("$wall/posts")->assertJsonCount(2, 'data');
        $this->as($me)->getJson('/api/v1/fans/access')->assertJsonPath('data.walls.*.username', ['ines']);
        // It goes one way only
        $this->as($ines)->getJson("/api/v1/fans/people/{$me->id}")
            ->assertJsonPath('data.access', 'none')->assertJsonPath('data.sees_me', true);

        $this->as($ines)->deleteJson("/api/v1/fans/access/{$me->id}")->assertNoContent();
        $this->as($me)->getJson("$wall/posts")->assertJsonCount(1, 'data');
    }

    public function test_the_wall_of_a_minor_shows_nothing_before(): void
    {
        $noah = $this->minor('noah');
        $this->share($noah);
        $me = $this->fan('marcel');

        $this->as($me)->getJson("/api/v1/fans/people/{$noah->id}")->assertJsonPath('data.posts_count', 0);
        $this->as($me)->getJson("/api/v1/fans/people/{$noah->id}/posts")->assertJsonCount(0, 'data');

        $this->accept($noah, $me);
        $this->as($me)->getJson("/api/v1/fans/people/{$noah->id}/posts")->assertJsonCount(1, 'data');
    }
}
