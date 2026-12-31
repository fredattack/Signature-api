<?php

namespace Tests\Feature\Fans;

use App\Enums\PostStatus;
use App\Models\FanChallenge;
use App\Models\FanChallengeEntry;
use App\Models\FanPost;
use App\Models\FanProfile;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

class ChallengeTest extends FansTestCase
{
    /**
     * @param  array<string, mixed>  $options
     */
    private function challenge(array $options = ['--bingo' => true]): FanChallenge
    {
        $this->artisan('fans:event', [
            'name' => 'Fan Fest', 'city' => 'Liège', 'from' => today()->toDateString(), 'to' => today()->toDateString(), ...$options,
        ])->assertSuccessful();

        return FanChallenge::firstOrFail();
    }

    /** The challenges are for signIdol+. */
    protected function fan(string $username, array $attributes = []): FanProfile
    {
        $fan = parent::fan($username, $attributes);
        $fan->user?->update(['is_premium' => true, 'premium_expires_at' => now()->addYear()]);

        return $fan;
    }

    /**
     * @param  array<int, string>  $locales
     */
    private function contestFile(array $locales): string
    {
        $path = tempnam(sys_get_temp_dir(), 'contest');
        file_put_contents((string) $path, json_encode([
            'prize' => array_fill_keys($locales, 'Deux places de concert'),
            'rules' => array_fill_keys($locales, 'Le règlement. Apple ne participe pas.'),
        ]));

        return (string) $path;
    }

    private function in(FanChallenge $challenge, FanProfile $fan, PostStatus $status = PostStatus::Visible): FanPost
    {
        $post = $this->share($fan, attributes: ['status' => $status]);
        $post->groups()->attach($challenge->group_id);

        return $post;
    }

    private function fill(FanChallenge $challenge, FanProfile $fan, int $position, FanPost $post): TestResponse
    {
        return $this->as($fan)->putJson("/api/v1/fans/challenges/{$challenge->id}/cells/$position", ['post_id' => $post->id]);
    }

    private function decide(string $decision, string $id): void
    {
        $this->post(URL::temporarySignedRoute('moderation.decide', now()->addHour(), absolute: false), ['decision' => $decision, 'id' => $id])
            ->assertSessionHasNoErrors();
    }

    public function test_three_in_a_row_win_once_the_pictures_are_checked(): void
    {
        $challenge = $this->challenge();
        $ines = $this->minor('ines');
        $url = "/api/v1/fans/challenges/{$challenge->id}";

        $this->as($ines)->getJson($url)->assertJsonCount(9, 'data.cells')->assertJsonPath('data.state', null)->assertJsonPath('data.is_allowed', true);
        $this->as($ines)->putJson("$url/entry")->assertOk()->assertJsonPath('data.state', 'playing');

        $this->fill($challenge, $ines, 0, $this->in($challenge, $ines))->assertOk();
        $this->fill($challenge, $ines, 4, $this->in($challenge, $ines))->assertOk();
        $last = $this->in($challenge, $ines, PostStatus::Pending);
        $this->fill($challenge, $ines, 8, $last)->assertJsonPath('data.state', 'playing')->assertJsonPath('data.cells.8.post.id', $last->id);

        $this->decide('keep', $last->id);

        $this->as($ines)->getJson($url)->assertJsonPath('data.state', 'won')->assertJsonPath('data.line', [0, 4, 8]);
    }

    public function test_a_cell_takes_one_own_selfie_of_the_event(): void
    {
        $challenge = $this->challenge();
        $ines = $this->fan('ines');
        $post = $this->in($challenge, $ines);
        $this->fill($challenge, $ines, 0, $post)->assertNotFound();
        $this->as($ines)->putJson("/api/v1/fans/challenges/{$challenge->id}/entry")->assertOk();

        $this->fill($challenge, $ines, 0, $post)->assertOk();
        $this->fill($challenge, $ines, 1, $post)->assertJsonPath('data.cells.0.post', null)->assertJsonPath('data.cells.1.post.id', $post->id);
        $this->fill($challenge, $ines, 9, $post)->assertNotFound();
        $this->fill($challenge, $ines, 2, $this->share($ines))->assertNotFound();
        $this->fill($challenge, $ines, 2, $this->in($challenge, $this->fan('marcel')))->assertNotFound();

        $this->as($ines)->deleteJson("/api/v1/fans/posts/{$post->id}")->assertNoContent();
        $this->as($ines)->getJson("/api/v1/fans/challenges/{$challenge->id}")->assertJsonPath('data.cells.1.post', null);
    }

    public function test_a_prize_needs_rules_an_adult_and_a_person(): void
    {
        $challenge = $this->challenge(['--contest' => $this->contestFile(['fr', 'en', 'nl', 'it', 'de', 'es'])]);
        $url = "/api/v1/fans/challenges/{$challenge->id}";
        $this->as($this->minor('noah'))->putJson("$url/entry", ['accepts_rules' => true])->assertJsonValidationErrors('age');
        $ines = $this->fan('ines');
        $this->as($ines)->putJson("$url/entry")->assertJsonValidationErrors('accepts_rules');
        $this->as($ines)->putJson("$url/entry", ['accepts_rules' => true])->assertOk()->assertJsonPath('data.prize.fr', 'Deux places de concert');

        foreach ([3, 4] as $position) {
            $this->fill($challenge, $ines, $position, $this->in($challenge, $ines));
        }
        $this->fill($challenge, $ines, 5, $this->in($challenge, $ines))->assertJsonPath('data.state', 'checking');
        $entry = FanChallengeEntry::firstOrFail();
        $this->get(URL::temporarySignedRoute('moderation', now()->addHour(), absolute: false))->assertOk()->assertSee('Une star du coin');

        $this->decide('refuse_win', $entry->id);
        $this->as($ines)->getJson($url)->assertJsonPath('data.state', 'refused');
        $this->as($ines)->getJson('/api/v1/fans/notices')->assertJsonPath('data.0.can_be_contested', true);

        // Another selfie in the cell: looked at again
        $this->fill($challenge, $ines, 5, $this->in($challenge, $ines))->assertJsonPath('data.state', 'checking');
        $this->decide('confirm_win', $entry->id);
        $this->as($ines)->getJson($url)->assertJsonPath('data.state', 'won');
        $this->artisan('fans:winners')->expectsOutputToContain($ines->user->email)->assertSuccessful();
    }

    public function test_only_signidol_plus_plays(): void
    {
        $challenge = $this->challenge();
        $ines = $this->fan('ines');
        $url = "/api/v1/fans/challenges/{$challenge->id}";
        $ines->user?->update(['premium_expires_at' => now()->subDay()]);

        $this->as($ines)->getJson($url)->assertJsonPath('data.needs_plus', true)->assertJsonCount(9, 'data.cells');
        $this->as($ines)->putJson("$url/entry")->assertForbidden()->assertJsonPath('code', 'plus_required');
        $this->assertDatabaseCount('fan_challenge_entries', 0);

        $ines->user?->update(['premium_expires_at' => now()->addDay()]);
        $this->as($ines)->putJson("$url/entry")->assertOk()->assertJsonPath('data.needs_plus', false);

        // signIdol+ ends during the event: the game goes on
        $ines->user?->update(['is_premium' => false]);
        $this->fill($challenge, $ines, 0, $this->in($challenge, $ines))->assertOk()->assertJsonPath('data.needs_plus', false);

        config(['fans.challenges_need_plus' => false]);
        $this->as($this->minor('noah'))->putJson("$url/entry")->assertOk();
    }

    public function test_a_contest_does_not_open_without_all_its_rules(): void
    {
        $this->artisan('fans:event', [
            'name' => 'Fan Fest', 'city' => 'Liège', 'from' => '2027-06-18', 'to' => '2027-06-20', '--contest' => $this->contestFile(['fr', 'en']),
        ])->assertFailed();
        $this->assertDatabaseCount('fan_groups', 0);
    }

    public function test_the_challenge_closes_with_its_event(): void
    {
        $challenge = $this->challenge();
        $this->travel(9)->days();

        $this->as($this->fan('ines'))->putJson("/api/v1/fans/challenges/{$challenge->id}/entry")->assertJsonValidationErrors('challenge');
    }
}
