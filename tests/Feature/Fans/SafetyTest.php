<?php

namespace Tests\Feature\Fans;

use App\Enums\PostStatus;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Models\FanReport;
use Illuminate\Support\Facades\URL;

class SafetyTest extends FansTestCase
{
    private function reportPost(FanProfile $by, FanPost $post, string $reason): void
    {
        $this->as($by)->postJson('/api/v1/fans/reports', ['post_id' => $post->id, 'reason' => $reason])->assertCreated();
    }

    private function decide(string $decision, string $id, ?string $reason = null): void
    {
        $this->post(URL::temporarySignedRoute('moderation.decide', now()->addHour(), absolute: false), [
            'decision' => $decision, 'id' => $id, 'reason' => $reason,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    /**
     * @return array<int, string>
     */
    private function noticesOf(FanProfile $fan): array
    {
        return $this->as($fan)->getJson('/api/v1/fans/notices')->assertOk()->json('data.*.kind');
    }

    public function test_the_person_in_the_picture_is_heard_at_once(): void
    {
        $post = $this->share($ines = $this->fan('ines'));
        $star = $this->fan('zoe');

        $this->reportPost($star, $post, 'its_me');

        $this->assertSame([], $this->feedOf($star));
        $this->assertSame(['hidden'], $this->noticesOf($ines));
    }

    public function test_other_reports_need_three_fans_or_a_person(): void
    {
        $post = $this->share($this->fan('ines'));
        $reader = $this->fan('reader');

        $this->reportPost($a = $this->fan('fan_a'), $post, 'fake');
        $this->reportPost($a, $post, 'fake');
        $this->reportPost($a, $post, 'insult');
        $this->reportPost($this->fan('fan_b'), $post, 'fake');
        $this->assertCount(1, $this->feedOf($reader));

        $this->reportPost($this->fan('fan_c'), $post, 'other');
        $this->assertCount(0, $this->feedOf($reader));
    }

    public function test_a_kept_post_is_not_hidden_again_without_a_person(): void
    {
        $post = $this->share($ines = $this->fan('ines'));
        $marcel = $this->fan('marcel');
        $this->reportPost($marcel, $post, 'its_me');

        $this->decide('keep', $post->id);
        $this->reportPost($marcel, $post, 'its_me');

        $this->assertSame(PostStatus::Visible, $post->refresh()->status);
        $this->assertEqualsCanonicalizing(['hidden', 'restored'], $this->noticesOf($ines));
        $this->assertSame(['report_closed'], $this->noticesOf($marcel));
        $this->assertSame(1, FanReport::whereNull('closed_at')->count());
    }

    public function test_a_removal_is_explained_and_can_be_contested_once(): void
    {
        $post = $this->share($ines = $this->fan('ines'));
        $this->decide('remove', $post->id, 'fake');

        $notice = $this->as($ines)->getJson('/api/v1/fans/notices')
            ->assertJsonPath('data.0.kind', 'removed')->assertJsonPath('data.0.reason', 'fake')
            ->assertJsonPath('data.0.can_be_contested', true)->json('data.0.id');

        $this->as($ines)->postJson("/api/v1/fans/notices/$notice/contest", ['details' => 'Elle a signé devant moi.'])->assertOk();
        $this->as($ines)->postJson("/api/v1/fans/notices/$notice/contest", ['details' => 'Encore.'])->assertUnprocessable();
        $this->assertDatabaseHas('fan_reports', ['reason' => 'appeal', 'post_id' => $post->id, 'closed_at' => null]);

        $this->decide('dismiss', FanReport::firstWhere('reason', 'appeal')->id);
        $this->assertContains('report_closed', $this->noticesOf($ines));
    }

    public function test_a_suspended_fan_disappears_but_can_read_why(): void
    {
        $post = $this->share($ines = $this->fan('ines'));
        $marcel = $this->fan('marcel');
        $this->decide('suspend', $ines->id, 'insult');

        $this->assertSame([], $this->feedOf($marcel));
        $this->as($ines)->getJson('/api/v1/fans/posts')->assertForbidden()->assertJsonPath('code', 'suspended');
        $this->assertSame(['suspended'], $this->noticesOf($ines));

        $this->decide('reinstate', $ines->id);
        $this->assertSame([$post->id], $this->feedOf($marcel));
    }

    public function test_a_report_never_reveals_a_hidden_post(): void
    {
        $post = $this->share($this->minor('noah'));

        $this->as($this->fan('ines'))->postJson('/api/v1/fans/reports', ['post_id' => $post->id, 'reason' => 'fake'])->assertNotFound();
    }

    public function test_the_page_of_the_moderator_needs_a_valid_link(): void
    {
        $post = $this->share($this->fan('ines'), attributes: ['status' => PostStatus::Pending, 'phrase' => '<script>alert(1)</script>']);

        $this->get('/moderation')->assertForbidden();
        $this->post('/moderation', ['decision' => 'keep', 'id' => $post->id])->assertForbidden();
        $this->get("/moderation/images/{$post->id}")->assertForbidden();

        $link = URL::temporarySignedRoute('moderation', now()->addHour(), absolute: false);
        $page = $this->get($link)->assertOk()->assertSee('Maya Bell')->assertDontSee('<script>alert', false);
        preg_match('/<img src="([^"]+)"/', (string) $page->getContent(), $image);
        $this->get(html_entity_decode($image[1]))->assertOk();

        $this->decide('keep', $post->id);
        $this->assertSame(PostStatus::Visible, $post->refresh()->status);

        $this->travel(2)->hours();
        $this->get($link)->assertForbidden();
    }

    public function test_the_command_gives_the_link(): void
    {
        $this->artisan('fans:moderate')->expectsOutputToContain('/moderation?expires=')->assertSuccessful();
    }
}
