<?php

namespace App\Services\Fans;

use App\Enums\PostStatus;
use App\Models\FanChallengeCell;
use App\Models\FanChallengeEntry;
use App\Models\FanPost;

/** Three cells in a row, whose selfies were all checked. */
class ChallengeBoard
{
    private const LINES = [[0, 1, 2], [3, 4, 5], [6, 7, 8], [0, 3, 6], [1, 4, 7], [2, 5, 8], [0, 4, 8], [2, 4, 6]];

    /**
     * @return array<int, int>|null
     */
    public function line(FanChallengeEntry $entry): ?array
    {
        $filled = $entry->cells()->with('post')->get()
            ->filter(fn (FanChallengeCell $cell) => $cell->post->status === PostStatus::Visible)
            ->pluck('position')->all();

        foreach (self::LINES as $line) {
            if (array_diff($line, $filled) === []) {
                return $line;
            }
        }

        return null;
    }

    /**
     * Without a prize the line wins at once. With one, a person looks first.
     */
    public function refresh(FanChallengeEntry $entry): void
    {
        if ($entry->won_at !== null) {
            return;
        }

        $isComplete = $this->line($entry) !== null;

        if ($isComplete !== ($entry->completed_at !== null)) {
            $entry->update([
                'completed_at' => $isComplete ? now() : null,
                'refused_at' => null,
                'won_at' => $isComplete && ! $entry->challenge->hasPrize() ? now() : null,
            ]);
        }
    }

    /** A post was accepted, or taken down. */
    public function refreshFor(FanPost $post): void
    {
        FanChallengeEntry::whereIn('id', FanChallengeCell::where('post_id', $post->id)->select('entry_id'))
            ->get()
            ->each(fn (FanChallengeEntry $entry) => $this->refresh($entry));
    }
}
