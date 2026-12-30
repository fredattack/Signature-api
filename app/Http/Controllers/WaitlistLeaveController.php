<?php

namespace App\Http\Controllers;

use App\Actions\Waitlist\LeaveWaitlistAction;
use App\Models\WaitlistEntry;
use Illuminate\Contracts\View\View;

class WaitlistLeaveController extends Controller
{
    /**
     * Ask before removing: mail programs open links by themselves
     */
    public function show(string $entry): View
    {
        return $this->page($entry, left: ! WaitlistEntry::whereKey($entry)->exists());
    }

    /**
     * Leave the waitlist
     */
    public function destroy(string $entry, LeaveWaitlistAction $action): View
    {
        $page = $this->page($entry, left: true);
        $action->execute($entry);

        return $page;
    }

    private function page(string $entry, bool $left): View
    {
        $locale = WaitlistEntry::whereKey($entry)->value('locale');

        if (is_string($locale)) {
            app()->setLocale($locale);
        }

        return view('waitlist.leave', ['left' => $left]);
    }
}
