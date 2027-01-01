<?php

namespace Tests\Feature\Fans;

use App\Enums\NoticeKind;
use App\Enums\ReportReason;
use App\Models\FanNotice;
use App\Models\FanProfile;
use App\Models\FanReport;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Support\Facades\Storage;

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

    public function test_a_fan_without_signidol_plus_still_erases_their_profile(): void
    {
        $ines = $this->fan('ines');
        $post = $this->share($ines);
        $this->endPlus($ines);

        $this->as($ines)->deleteJson('/api/v1/fans/profile')->assertNoContent();

        $this->assertDatabaseCount('fan_profiles', 0);
        $this->assertDatabaseCount('fan_posts', 0);
        $this->assertDatabaseCount('signatures', 1);
        Storage::assertMissing($post->image_path);
    }

    public function test_a_minor_does_not_come_back_as_an_adult(): void
    {
        $lou = $this->minor('lou');

        $this->as($lou)->deleteJson('/api/v1/fans/profile')->assertNoContent();
        $this->as($lou)->postJson('/api/v1/fans/profile', ['username' => 'lou2', 'birth_date' => '1990-05-01'])->assertCreated();

        $again = FanProfile::firstWhere('username', 'lou2');
        $this->assertTrue($again?->isMinor());
        $this->assertFalse($again->is_searchable);
    }

    public function test_a_suspended_fan_does_not_start_over(): void
    {
        $ines = $this->fan('ines', ['suspended_at' => now()]);

        $this->as($ines)->deleteJson('/api/v1/fans/profile')->assertForbidden();
        $this->assertDatabaseCount('fan_profiles', 1);
    }

    public function test_reports_and_decisions_leave_after_a_year(): void
    {
        $ines = $this->fan('ines');
        $kind = NoticeKind::cases()[0];
        $reason = ReportReason::cases()[0];
        foreach ([now()->subMonths(13), now()->subMonths(11)] as $day) {
            FanReport::create(['profile_id' => $ines->id, 'reason' => $reason, 'closed_at' => $day]);
            FanNotice::create(['profile_id' => $ines->id, 'kind' => $kind])->forceFill(['created_at' => $day])->save();
        }
        $open = FanReport::create(['profile_id' => $ines->id, 'reason' => $reason]);
        $open->forceFill(['created_at' => now()->subYears(2)])->save();

        $this->artisan('model:prune', ['--model' => [FanReport::class, FanNotice::class]])->assertSuccessful();

        $this->assertDatabaseCount('fan_reports', 2);
        $this->assertModelExists($open);
        $this->assertDatabaseCount('fan_notices', 1);
    }
}
