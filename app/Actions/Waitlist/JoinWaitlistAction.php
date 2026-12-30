<?php

namespace App\Actions\Waitlist;

use App\Models\WaitlistEntry;

class JoinWaitlistAction
{
    /**
     * Keep an address to announce the release to, once
     */
    public function execute(string $email, string $locale): WaitlistEntry
    {
        return WaitlistEntry::createOrFirst(['email' => $email], ['locale' => $locale]);
    }
}
