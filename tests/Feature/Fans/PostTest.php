<?php

namespace Tests\Feature\Fans;

use App\Enums\PostStatus;
use App\Models\FanBlock;
use App\Models\FanPost;
use Illuminate\Support\Facades\Storage;

class PostTest extends FansTestCase
{
    public function test_a_selfie_shows_at_once_by_default(): void
    {
        $ines = $this->fan('ines');

        $id = $this->as($ines)->postJson('/api/v1/fans/posts', ['signature_id' => $this->signature($ines)->client_id, 'star_name' => 'Zoé Karm'])
            ->assertCreated()->assertJsonPath('data.status', 'visible')->json('data.id');

        $this->assertSame([$id], $this->feedOf($this->fan('marcel')));
    }

    public function test_a_selfie_waits_for_a_check_then_shows(): void
    {
        config(['fans.review_pictures' => true]);
        $ines = $this->fan('ines');
        $marcel = $this->fan('marcel');
        $signature = $this->signature($ines);
        $data = ['signature_id' => $signature->client_id, 'star_name' => 'Zoé Karm', 'city' => 'Liège', 'phrase' => 'On a parlé de son chien.'];

        $id = $this->as($ines)->postJson('/api/v1/fans/posts', $data)->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.is_mine', true)
            ->assertJsonPath('data.image_width', 1080)
            ->json('data.id');
        // Sent again after a lost connection
        $this->as($ines)->postJson('/api/v1/fans/posts', $data)->assertCreated()->assertJsonPath('data.id', $id);

        $this->assertSame([$id], $this->feedOf($ines));
        $this->assertSame([], $this->feedOf($marcel));
        $this->as($marcel)->getJson("/api/v1/fans/posts/$id/image")->assertNotFound();

        FanPost::findOrFail($id)->update(['status' => PostStatus::Visible]);

        $this->assertSame([$id], $this->feedOf($marcel));
        $this->as($marcel)->get("/api/v1/fans/posts/$id/image")->assertOk();
    }

    public function test_the_rules_come_first(): void
    {
        $ines = $this->fan('ines', ['rules_version' => null]);
        $data = ['signature_id' => $this->signature($ines)->client_id, 'star_name' => 'Zoé Karm'];

        $this->as($ines)->postJson('/api/v1/fans/posts', $data)->assertJsonValidationErrors('rules');
        $this->as($ines)->postJson('/api/v1/fans/rules', ['version' => 1])->assertOk()->assertJsonPath('data.has_accepted_rules', true);
        $this->as($ines)->postJson('/api/v1/fans/posts', $data)->assertCreated();
    }

    public function test_the_selfie_of_someone_else_cannot_be_published(): void
    {
        $signature = $this->signature($this->fan('ines'));

        $this->as($this->fan('marcel'))
            ->postJson('/api/v1/fans/posts', ['signature_id' => $signature->id, 'star_name' => 'Zoé Karm'])
            ->assertNotFound();
    }

    public function test_the_text_is_filtered(): void
    {
        $ines = $this->fan('ines');
        $signature = $this->signature($ines);

        foreach (['Quel connard !', 'P.U.T.E', 'Appelle-moi au 0470 12 34 56', 'www.exemple.be', 'moi@exemple.be'] as $phrase) {
            $this->as($ines)->postJson('/api/v1/fans/posts', [
                'signature_id' => $signature->id, 'star_name' => 'Zoé Karm', 'phrase' => $phrase,
            ])->assertJsonValidationErrors('phrase');
        }

        $this->as($ines)->postJson('/api/v1/fans/posts', [
            'signature_id' => $signature->id, 'star_name' => 'Zoé Karm', 'phrase' => 'Le 31/12/2026 à 20 h, dans le Concert n° 3 !',
        ])->assertCreated();
    }

    public function test_the_posts_of_a_minor_only_show_to_accepted_fans(): void
    {
        $noah = $this->minor('noah');
        $post = $this->share($noah);
        $ines = $this->fan('ines');

        $this->assertSame([], $this->feedOf($ines));
        $this->as($ines)->getJson("/api/v1/fans/posts/{$post->id}")->assertNotFound();

        $this->accept($noah, $ines);

        $this->assertSame([$post->id], $this->feedOf($ines));
    }

    public function test_a_minor_stays_private_even_with_an_open_audience(): void
    {
        $noah = $this->fan('noah', ['birth_date' => today()->subYears(15)]);
        $this->share($noah);

        $this->assertSame([], $this->feedOf($this->fan('ines')));
    }

    public function test_an_adult_can_choose_accepted_fans_only(): void
    {
        $ines = $this->fan('ines');
        $this->share($ines);
        $marcel = $this->fan('marcel');
        $this->assertCount(1, $this->feedOf($marcel));

        $this->as($ines)->patchJson('/api/v1/fans/profile', ['audience' => 'accepted'])->assertOk();

        $this->assertCount(0, $this->feedOf($marcel));
    }

    public function test_a_block_hides_both_ways(): void
    {
        $ines = $this->fan('ines');
        $marcel = $this->fan('marcel');
        $hers = $this->share($ines);
        $his = $this->share($marcel, 'Eddy Volt');
        $this->accept($ines, $marcel);

        $this->as($ines)->putJson("/api/v1/fans/blocks/{$marcel->id}")->assertNoContent();

        $this->assertSame([$hers->id], $this->feedOf($ines));
        $this->assertSame([$his->id], $this->feedOf($marcel));
        $this->as($ines)->getJson('/api/v1/fans/blocks')->assertJsonPath('data.*.username', ['marcel']);

        $this->as($ines)->deleteJson("/api/v1/fans/blocks/{$marcel->id}")->assertNoContent();
        $this->assertSame(0, FanBlock::count());
        // The wall has to be asked for again
        $this->assertDatabaseCount('fan_links', 0);
    }

    public function test_a_withdrawn_post_leaves_no_copy(): void
    {
        $ines = $this->fan('ines');
        $post = $this->share($ines);

        $this->as($this->fan('marcel'))->deleteJson("/api/v1/fans/posts/{$post->id}")->assertNotFound();
        $this->as($ines)->deleteJson("/api/v1/fans/posts/{$post->id}")->assertNoContent();

        Storage::assertMissing($post->image_path);
        $this->assertDatabaseCount('fan_posts', 0);
        $this->assertDatabaseHas('signatures', ['id' => $post->signature_id, 'deleted_at' => null]);
    }

    public function test_deleting_the_autograph_withdraws_its_post(): void
    {
        $ines = $this->fan('ines');
        $post = $this->share($ines);

        $this->as($ines)->deleteJson("/api/v1/signatures/{$post->signature_id}")->assertOk();

        Storage::assertMissing($post->image_path);
        $this->assertDatabaseCount('fan_posts', 0);
    }

    public function test_deleting_the_account_erases_everything(): void
    {
        $ines = $this->fan('ines');
        $ines->user->update(['password_hash' => null]);
        $post = $this->share($ines);

        $this->as($ines)->deleteJson('/api/v1/me')->assertSuccessful();

        Storage::assertMissing($post->image_path);
        $this->assertDatabaseCount('fan_posts', 0);
        $this->assertDatabaseCount('fan_profiles', 0);
    }

    public function test_a_clap_counts_once(): void
    {
        $post = $this->share($this->fan('ines'));
        $marcel = $this->fan('marcel');

        $this->as($marcel)->putJson("/api/v1/fans/posts/{$post->id}/clap")->assertNoContent();
        $this->as($marcel)->putJson("/api/v1/fans/posts/{$post->id}/clap")->assertNoContent();
        $this->as($marcel)->getJson("/api/v1/fans/posts/{$post->id}")
            ->assertJsonPath('data.claps_count', 1)->assertJsonPath('data.is_clapped', true);

        $this->as($marcel)->deleteJson("/api/v1/fans/posts/{$post->id}/clap")->assertNoContent();
        $this->as($marcel)->getJson("/api/v1/fans/posts/{$post->id}")->assertJsonPath('data.claps_count', 0);
    }

    public function test_a_wish_makes_an_empty_place_for_the_star(): void
    {
        $ines = $this->fan('ines');
        $first = $this->share($ines, 'Eddy Volt');
        $again = $this->share($ines, 'eddy  volt');
        $marcel = $this->fan('marcel');

        $this->as($marcel)->postJson("/api/v1/fans/posts/{$first->id}/wish")->assertCreated();
        $id = $this->as($marcel)->postJson("/api/v1/fans/posts/{$again->id}/wish")->assertSuccessful()->json('data.id');

        $this->as($marcel)->getJson('/api/v1/fans/wishes')->assertJsonCount(1, 'data')->assertJsonPath('data.0.city', 'Liège');
        $this->as($marcel)->getJson('/api/v1/fans/posts')->assertJsonPath('data.*.is_wished', [true, true]);
        $this->as($marcel)->deleteJson("/api/v1/fans/wishes/$id")->assertNoContent();
    }

    public function test_the_feed_goes_on_page_after_page(): void
    {
        config(['fans.page_size' => 2]);
        $ines = $this->fan('ines');
        foreach ([1, 2, 3] as $day) {
            $this->share($ines, "Star $day", ['published_at' => now()->subDays($day)]);
        }

        $page = $this->as($ines)->getJson('/api/v1/fans/posts')->assertJsonPath('data.*.star_name', ['Star 1', 'Star 2']);
        $this->as($ines)->getJson('/api/v1/fans/posts?cursor='.$page->json('meta.next_cursor'))
            ->assertJsonPath('data.*.star_name', ['Star 3'])->assertJsonPath('meta.next_cursor', null);
    }
}
