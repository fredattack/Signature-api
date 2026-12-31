<?php

namespace App\Actions\Fan;

use App\Models\FanBlock;
use App\Models\FanLink;
use App\Models\FanProfile;
use Illuminate\Support\Facades\DB;

class BlockFanAction
{
    /** Neither sees the other any more, and unblocking does not reopen the walls. */
    public function execute(FanProfile $fan, FanProfile $other): void
    {
        DB::transaction(function () use ($fan, $other): void {
            FanBlock::firstOrCreate(['blocker_id' => $fan->id, 'blocked_id' => $other->id]);
            FanLink::where(['requester_id' => $fan->id, 'owner_id' => $other->id])->delete();
            FanLink::where(['requester_id' => $other->id, 'owner_id' => $fan->id])->delete();
        });
    }
}
