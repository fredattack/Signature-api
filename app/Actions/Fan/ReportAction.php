<?php

namespace App\Actions\Fan;

use App\Enums\NoticeKind;
use App\Enums\PostStatus;
use App\Enums\ReportReason;
use App\Models\FanGroup;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Models\FanReport;
use Illuminate\Support\Facades\DB;

class ReportAction
{
    /** From this many fans, a picture is hidden before a person looks at it. */
    private const HIDE_AFTER = 3;

    public function __construct(private readonly TellFanAction $tell) {}

    public function execute(FanProfile $reporter, ?FanProfile $profile, ?FanPost $post, ?FanGroup $group, string $reason, ?string $details): FanReport
    {
        return DB::transaction(function () use ($reporter, $profile, $post, $group, $reason, $details): FanReport {
            $report = FanReport::updateOrCreate([
                'reporter_id' => $reporter->id,
                'profile_id' => $profile?->id,
                'post_id' => $post?->id,
                'group_id' => $group?->id,
                'reason' => ReportReason::from($reason),
                'closed_at' => null,
            ], ['details' => $details]);

            if ($post && $post->status === PostStatus::Visible && $this->mustHide($post, $report)) {
                $post->update(['status' => PostStatus::Hidden]);
                $this->tell->execute($post->profile, NoticeKind::Hidden, $report->reason, $post);
            }

            return $report;
        });
    }

    /**
     * Whoever is in the picture is heard at once. If a person already decided
     * that it could stay, the same request waits for them again.
     */
    private function mustHide(FanPost $post, FanReport $report): bool
    {
        $reports = FanReport::where('post_id', $post->id);

        if ((clone $reports)->where('decision', 'kept')->exists()) {
            return false;
        }

        return $report->reason === ReportReason::ItsMe
            || $reports->whereNull('closed_at')->distinct()->count('reporter_id') >= self::HIDE_AFTER;
    }
}
