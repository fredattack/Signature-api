<?php

namespace App\Console\Commands;

use App\Models\FanChallengeEntry;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class ListFanWinners extends Command
{
    protected $signature = 'fans:winners';

    protected $description = 'Who won a prize, with the address to write to';

    public function handle(): int
    {
        FanChallengeEntry::with(['profile.user', 'challenge.group'])
            ->whereNotNull('won_at')
            ->whereHas('challenge', fn (Builder $challenge) => $challenge->whereNotNull('prize'))
            ->oldest('won_at')
            ->each(fn (FanChallengeEntry $entry) => $this->line(implode('  ', [
                $entry->won_at?->toDateString(),
                $entry->challenge->group->name,
                $entry->profile->username,
                $entry->profile->user?->email,
            ])));

        return self::SUCCESS;
    }
}
