<?php

namespace Tests\Feature\Fans;

use App\Models\FanProfile;
use App\Models\User;
use App\Services\JwtService;

class PlusTest extends FansTestCase
{
    private function endPlus(FanProfile $fan): void
    {
        $fan->user->update(['premium_expires_at' => now()->subMinute()]);
    }

    public function test_nothing_opens_without_signidol_plus(): void
    {
        $ines = $this->fan('ines');
        $post = $this->share($this->fan('marcel'));
        $this->endPlus($ines);

        foreach (['posts', "posts/{$post->id}", "posts/{$post->id}/image", "people/{$post->profile_id}", 'people?q=marcel', 'groups', 'access', 'wishes', 'blocks'] as $path) {
            $this->as($ines)->getJson("/api/v1/fans/$path")->assertForbidden()->assertJsonPath('code', 'plus_required');
        }
        $this->as($ines)->postJson('/api/v1/fans/posts')->assertForbidden();
    }

    public function test_a_profile_is_made_with_signidol_plus_only(): void
    {
        $user = User::factory()->create();

        $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->postJson('/api/v1/fans/profile', ['username' => 'ines', 'birth_date' => '1990-05-01'])
            ->assertForbidden()->assertJsonPath('code', 'plus_required');
        $this->assertDatabaseCount('fan_profiles', 0);
    }

    public function test_a_fan_leaves_the_tab_with_signidol_plus_and_comes_back(): void
    {
        $ines = $this->fan('ines');
        $marcel = $this->fan('marcel');
        $post = $this->share($marcel);
        $this->accept($marcel, $ines);
        $this->assertSame([$post->id], $this->feedOf($ines));

        $this->endPlus($marcel);

        $this->assertSame([], $this->feedOf($ines));
        $this->as($ines)->getJson("/api/v1/fans/posts/{$post->id}/image")->assertNotFound();
        $this->as($ines)->getJson("/api/v1/fans/people/{$marcel->id}")->assertNotFound();
        $this->as($ines)->getJson('/api/v1/fans/people?q=marcel')->assertJsonCount(0, 'data');
        $this->as($ines)->getJson('/api/v1/fans/access')->assertJsonCount(0, 'data.walls');

        $marcel->user->update(['premium_expires_at' => now()->addYear()]);
        $this->assertSame([$post->id], $this->feedOf($ines));
    }

    public function test_a_fan_without_signidol_plus_still_withdraws_their_posts(): void
    {
        $ines = $this->fan('ines');
        $post = $this->share($ines);
        $this->endPlus($ines);

        $this->as($ines)->getJson('/api/v1/fans/notices')->assertOk();
        $this->as($ines)->deleteJson("/api/v1/fans/posts/{$post->id}")->assertNoContent();
        $this->assertDatabaseCount('fan_posts', 0);
    }
}
