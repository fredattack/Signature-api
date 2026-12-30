<?php

namespace App\Actions\Waitlist;

use App\Models\WaitlistEntry;

class LeaveWaitlistAction
{
    /**
     * Forget an address. Nothing of it is kept.
     */
    public function execute(string $entryId): void
    {
        WaitlistEntry::whereKey($entryId)->delete();
    }
}
