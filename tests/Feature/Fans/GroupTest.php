<?php

namespace Tests\Feature\Fans;

use App\Enums\PostStatus;
use App\Models\FanGroup;
use App\Models\FanPost;
use App\Models\FanProfile;
use Illuminate\Support\Facades\URL;

class GroupTest extends FansTestCase
{
    private function event(string $name = 'Fan Fest Liège', int $from = 0, int $to = 1): FanGroup
    {
        $this->artisan('fans:event', [
            'name' => $name, 'city' => 'Liège',
            'from' => today()->addDays($from)->toDateString(), 'to' => today()->addDays($to)->toDateString(),
        ])->assertSuccessful();

        return FanGroup::where('kind', 'event')->where('name', $name)->firstOrFail();
    }

    /**
     * @param  array<int, string>  $groups
     */
    private function publish(FanProfile $fan, string $star, array $groups = [], string $city = 'Liège'): FanPost
    {
        $id = $this->as($fan)->postJson('/api/v1/fans/posts', [
            'signature_id' => $this->signature($fan, 's'.random_int(1, 999999))->id,
            'star_name' => $star, 'city' => $city, 'group_ids' => $groups,
        ])->assertCreated()->json('data.id');
        $post = FanPost::findOrFail($id);
        $post->update(['status' => PostStatus::Visible]);

        return $post;
    }

    public function test_a_selfie_joins_its_event_its_star_and_its_city(): void
    {
        $event = $this->event();
        $ines = $this->fan('ines');
        $marcel = $this->fan('marcel');
        $post = $this->publish($ines, 'Zoé Karm', [$event->id]);
        $this->publish($marcel, 'zoe karm', [$event->id], 'Bruxelles');
        $this->publish($marcel, 'Eddy Volt', [$event->id]);

        $this->as($marcel)->getJson("/api/v1/fans/posts/{$post->id}")->assertJsonPath('data.groups.*.name', ['Fan Fest Liège']);

        $this->as($ines)->getJson("/api/v1/fans/groups/{$event->id}")->assertOk()
            ->assertJsonPath('data.posts_count', 3)
            ->assertJsonPath('data.takes_posts', true)
            ->assertJsonCount(2, 'data.signing_now')
            ->assertJsonPath('data.top_fans.0.fan.username', 'marcel')
            ->assertJsonPath('data.top_fans.0.stars_count', 2)
            ->assertJsonPath('data.top_fans.1.is_me', true);

        $star = FanGroup::where('kind', 'star')->where('key', 'zoe-karm')->firstOrFail();
        $this->as($ines)->getJson("/api/v1/fans/groups/{$star->id}")
            ->assertJsonPath('data.posts_count', 2)->assertJsonCount(2, 'data.cities');
        $this->as($ines)->getJson("/api/v1/fans/groups/{$star->id}/posts")->assertJsonCount(2, 'data');
        $this->as($ines)->getJson('/api/v1/fans/groups')
            ->assertJsonPath('data.events.*.name', ['Fan Fest Liège'])->assertJsonCount(4, 'data.popular');
        $this->as($ines)->getJson('/api/v1/fans/groups?q=zoé')->assertJsonPath('data.found.*.id', [$star->id]);
    }

    public function test_the_selfies_of_a_private_fan_do_not_show_through_a_group(): void
    {
        $event = $this->event();
        $this->publish($this->minor('noah'), 'Star Du Village', [$event->id]);
        $me = $this->fan('marcel');

        $this->as($me)->getJson("/api/v1/fans/groups/{$event->id}")
            ->assertJsonPath('data.posts_count', 0)->assertJsonCount(0, 'data.signing_now')->assertJsonCount(0, 'data.top_fans');
        $this->as($me)->getJson("/api/v1/fans/groups/{$event->id}/posts")->assertJsonCount(0, 'data');
        $this->as($me)->getJson('/api/v1/fans/groups?q=village')->assertJsonCount(0, 'data.found');
        $star = FanGroup::where('kind', 'star')->firstOrFail();
        $this->as($me)->getJson("/api/v1/fans/groups/{$star->id}")->assertNotFound();
    }

    public function test_an_event_takes_selfies_around_its_days_only(): void
    {
        $past = $this->event('Passé', -20, -10);
        $later = $this->event('Plus tard', 5, 6);
        $ines = $this->fan('ines');

        $signature = $this->signature($ines);

        foreach ([$past, $later] as $event) {
            $this->as($ines)->postJson('/api/v1/fans/posts', [
                'signature_id' => $signature->id, 'star_name' => 'Zoé Karm', 'group_ids' => [$event->id],
            ])->assertJsonValidationErrors('group_ids');
        }
        $this->as($ines)->getJson('/api/v1/fans/groups')->assertJsonPath('data.events.*.name', ['Plus tard']);
    }

    public function test_a_hashtag_exists_once_and_can_be_closed(): void
    {
        $ines = $this->fan('ines');
        $marcel = $this->fan('marcel');
        $id = $this->as($ines)->postJson('/api/v1/fans/groups', ['name' => '#PremierRang'])->assertCreated()
            ->assertJsonPath('data.name', 'PremierRang')->assertJsonPath('data.is_member', true)->json('data.id');
        $this->as($marcel)->postJson('/api/v1/fans/groups', ['name' => 'premierrang'])->assertCreated()->assertJsonPath('data.id', $id);
        $this->as($ines)->postJson('/api/v1/fans/groups', ['name' => '#connard'])->assertJsonValidationErrors('name');
        $this->publish($ines, 'Zoé Karm', [$id]);

        $this->as($marcel)->deleteJson("/api/v1/fans/groups/$id/membership")->assertNoContent();
        $this->as($marcel)->postJson('/api/v1/fans/reports', ['group_id' => $id, 'reason' => 'insult'])->assertCreated();
        $this->get(URL::temporarySignedRoute('moderation', now()->addHour(), absolute: false))->assertOk()->assertSee('PremierRang');
        $this->post(URL::temporarySignedRoute('moderation.decide', now()->addHour(), absolute: false), [
            'decision' => 'close_group', 'id' => $id, 'reason' => 'insult',
        ])->assertSessionHasNoErrors();

        $this->as($marcel)->getJson("/api/v1/fans/groups/$id")->assertNotFound();
        $this->as($marcel)->postJson('/api/v1/fans/groups', ['name' => 'PremierRang'])->assertNotFound();
        $this->as($marcel)->getJson('/api/v1/fans/posts')->assertJsonCount(1, 'data')->assertJsonCount(0, 'data.0.groups');
        $this->as($ines)->getJson('/api/v1/fans/notices')
            ->assertJsonPath('data.0.kind', 'group_closed')->assertJsonPath('data.0.subject', 'PremierRang');
    }

    public function test_following_a_group(): void
    {
        $event = $this->event();
        $me = $this->fan('marcel');

        $this->as($me)->putJson("/api/v1/fans/groups/{$event->id}/membership")->assertNoContent();
        $this->as($me)->getJson('/api/v1/fans/groups')
            ->assertJsonPath('data.mine.0.is_member', true)->assertJsonPath('data.mine.0.members_count', 1);
        $this->as($me)->deleteJson("/api/v1/fans/groups/{$event->id}/membership")->assertNoContent();
        $this->as($me)->getJson('/api/v1/fans/groups')->assertJsonCount(0, 'data.mine');
    }
}
