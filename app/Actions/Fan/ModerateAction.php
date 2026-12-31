<?php

namespace App\Actions\Fan;

use App\Enums\NoticeKind;
use App\Enums\PostStatus;
use App\Enums\ReportReason;
use App\Models\FanChallengeEntry;
use App\Models\FanGroup;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Models\FanReport;
use App\Services\Fans\ChallengeBoard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** What a person decides about a post or a fan. */
class ModerateAction
{
    public function __construct(
        private readonly TellFanAction $tell,
        private readonly ChallengeBoard $board,
    ) {}

    /** The post may stay: seen for the first time, or after a report. */
    public function keep(FanPost $post): void
    {
        DB::transaction(function () use ($post): void {
            $before = $post->status;
            $post->update(['status' => PostStatus::Visible]);

            if ($before !== PostStatus::Visible) {
                $this->tell->execute(
                    $post->profile,
                    $before === PostStatus::Pending ? NoticeKind::Approved : NoticeKind::Restored,
                    post: $post
                );
            }
            $this->close(FanReport::where('post_id', $post->id), 'kept');
            $this->board->refreshFor($post);
        });
    }

    public function remove(FanPost $post, ReportReason $reason): void
    {
        DB::transaction(function () use ($post, $reason): void {
            $post->update(['status' => PostStatus::Hidden]);
            $this->tell->execute($post->profile, NoticeKind::Removed, $reason, $post);
            $this->close(FanReport::where('post_id', $post->id), 'removed');
            $this->board->refreshFor($post);
        });
    }

    public function suspend(FanProfile $fan, ReportReason $reason): void
    {
        DB::transaction(function () use ($fan, $reason): void {
            $fan->update(['suspended_at' => now()]);
            $this->tell->execute($fan, NoticeKind::Suspended, $reason);
            $this->close(FanReport::where('profile_id', $fan->id), 'suspended');
        });
    }

    public function reinstate(FanProfile $fan): void
    {
        DB::transaction(function () use ($fan): void {
            $fan->update(['suspended_at' => null]);
            $this->tell->execute($fan, NoticeKind::Reinstated);
            $this->close(FanReport::where('profile_id', $fan->id)->whereNull('post_id'), 'kept');
        });
    }

    /** A hashtag nobody should find any more; the selfies stay. */
    public function closeGroup(FanGroup $group, ReportReason $reason): void
    {
        DB::transaction(function () use ($group, $reason): void {
            $group->update(['hidden_at' => now()]);
            if ($group->creator) {
                $this->tell->execute($group->creator, NoticeKind::GroupClosed, $reason, about: $group->name);
            }
            $this->close(FanReport::where('group_id', $group->id), 'removed');
        });
    }

    /** The three selfies of the line are what the cells ask for. */
    public function confirmWin(FanChallengeEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $entry->update(['won_at' => now(), 'refused_at' => null]);
            $this->tell->execute($entry->profile, NoticeKind::ChallengeWon, about: $entry->challenge->group->name);
        });
    }

    public function refuseWin(FanChallengeEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $entry->update(['refused_at' => now()]);
            $this->tell->execute($entry->profile, NoticeKind::ChallengeRefused, about: $entry->challenge->group->name);
        });
    }

    /** Nothing to change after this report. */
    public function dismiss(FanReport $report): void
    {
        DB::transaction(fn () => $this->close(FanReport::whereKey($report->id), 'kept', true));
    }

    /**
     * Close what was open, and tell those who had reported
     *
     * @param  Builder<FanReport>  $reports
     */
    private function close(Builder $reports, string $decision, bool $tellsAppeals = false): void
    {
        $open = $reports->whereNull('closed_at')->with(['reporter', 'post'])->get();

        foreach ($open as $report) {
            $report->update(['closed_at' => now(), 'decision' => $decision]);

            // An appeal is answered by the notice of the decision itself
            if ($report->reporter && ($tellsAppeals || $report->reason !== ReportReason::Appeal)) {
                $this->tell->execute(
                    $report->reporter,
                    $decision === 'kept' ? NoticeKind::ReportClosed : NoticeKind::ReportFollowed,
                    $report->reason,
                    $report->post
                );
            }
        }
    }
}
