<?php

namespace App\Actions\Fan;

use App\Enums\NoticeKind;
use App\Enums\ReportReason;
use App\Models\FanNotice;
use App\Models\FanPost;
use App\Models\FanProfile;

class TellFanAction
{
    /** Every decision is told to the fan it concerns, with its reason. */
    public function execute(FanProfile $fan, NoticeKind $kind, ?ReportReason $reason = null, ?FanPost $post = null, ?string $about = null): FanNotice
    {
        return FanNotice::create([
            'profile_id' => $fan->id,
            'post_id' => $post?->id,
            'kind' => $kind,
            'reason' => $reason,
            'subject' => $about ?? $post?->star_name,
        ]);
    }
}
