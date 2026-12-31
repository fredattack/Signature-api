<?php

namespace App\Actions\Fan;

use App\Enums\ReportReason;
use App\Models\FanNotice;
use App\Models\FanProfile;
use App\Models\FanReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContestNoticeAction
{
    /**
     * A person looks at it again
     *
     * @throws ValidationException
     */
    public function execute(FanProfile $fan, FanNotice $notice, string $details): FanNotice
    {
        if (! $notice->canBeContested()) {
            throw ValidationException::withMessages(['notice' => ['This decision cannot be contested.']]);
        }

        return DB::transaction(function () use ($fan, $notice, $details): FanNotice {
            FanReport::create([
                'reporter_id' => $fan->id,
                'profile_id' => $fan->id,
                'post_id' => $notice->post_id,
                'reason' => ReportReason::Appeal,
                'details' => $details,
            ]);
            $notice->update(['contested_at' => now()]);

            return $notice;
        });
    }
}
