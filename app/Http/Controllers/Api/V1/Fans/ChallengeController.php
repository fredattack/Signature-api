<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Actions\Subscription\CheckPremiumAccessAction;
use App\Http\Resources\Fan\PostResource;
use App\Models\FanChallenge;
use App\Models\FanChallengeEntry;
use App\Models\FanPost;
use App\Services\Fans\ChallengeBoard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChallengeController extends FanController
{
    public function __construct(private readonly ChallengeBoard $board, private readonly CheckPremiumAccessAction $plus) {}

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->answer($request, $this->challenge($id));
    }

    /** Take part, with signIdol+. A contest asks for its rules first, and for an adult. */
    public function join(Request $request, string $id): JsonResponse
    {
        $challenge = $this->challenge($id);
        $this->mustBeOpen($challenge);

        if ($challenge->hasPrize()) {
            if ($this->fan($request)->isMinor()) {
                throw ValidationException::withMessages(['age' => ['This contest is for adults.']]);
            }
        }
        if ($this->needsPlus($request)) {
            return response()->json(['message' => 'The challenges are for signIdol+.', 'code' => 'plus_required'], 403);
        }
        if ($challenge->hasPrize()) {
            $request->validate(['accepts_rules' => ['required', 'accepted']]);
        }

        FanChallengeEntry::firstOrCreate(
            ['challenge_id' => $challenge->id, 'profile_id' => $this->fan($request)->id],
            ['rules_accepted_at' => now()]
        );

        return $this->answer($request, $challenge);
    }

    /** Put one of the selfies of this event in a cell. */
    public function fill(Request $request, string $id, string $position): JsonResponse
    {
        $request->validate(['post_id' => ['required', 'uuid']]);
        $challenge = $this->challenge($id);
        $entry = $this->openEntry($request, $challenge);
        abort_unless(isset($challenge->cells[(int) $position]), 404);

        $post = $this->fan($request)->posts()
            ->whereHas('groups', fn (Builder $groups) => $groups->whereKey($challenge->group_id))
            ->findOrFail($request->string('post_id')->toString());

        DB::transaction(function () use ($entry, $post, $position): void {
            // One selfie fills one cell
            $entry->cells()->where('post_id', $post->id)->delete();
            $entry->cells()->updateOrCreate(['position' => (int) $position], ['post_id' => $post->id]);
            $this->playAgain($entry);
        });

        return $this->answer($request, $challenge);
    }

    public function clear(Request $request, string $id, string $position): JsonResponse
    {
        $challenge = $this->challenge($id);
        $entry = $this->openEntry($request, $challenge);
        $entry->cells()->where('position', (int) $position)->delete();
        $this->playAgain($entry);

        return $this->answer($request, $challenge);
    }

    private function challenge(string $id): FanChallenge
    {
        return FanChallenge::with('group')->whereHas('group', fn (Builder $group) => $group->whereNull('hidden_at'))->findOrFail($id);
    }

    private function openEntry(Request $request, FanChallenge $challenge): FanChallengeEntry
    {
        $this->mustBeOpen($challenge);
        $entry = $challenge->entries()->where('profile_id', $this->fan($request)->id)->firstOrFail();

        if ($entry->won_at !== null) {
            throw ValidationException::withMessages(['challenge' => ['This challenge is already won.']]);
        }

        return $entry;
    }

    /** The board changed: a line that was refused, or waits, is looked at again. */
    private function playAgain(FanChallengeEntry $entry): void
    {
        $entry->update(['completed_at' => null, 'refused_at' => null]);
        $this->board->refresh($entry);
    }

    private function needsPlus(Request $request): bool
    {
        $user = $this->fan($request)->user;

        return config()->boolean('fans.challenges_need_plus') && ! ($user && $this->plus->execute($user));
    }

    private function mustBeOpen(FanChallenge $challenge): void
    {
        if (! $challenge->group->takesPosts()) {
            throw ValidationException::withMessages(['challenge' => ['This challenge is closed.']]);
        }
    }

    private function answer(Request $request, FanChallenge $challenge): JsonResponse
    {
        $fan = $this->fan($request);
        $entry = $challenge->entries()->where('profile_id', $fan->id)->first();
        $posts = $entry ? FanPost::query()->visibleTo($fan)->forDisplay($fan)
            ->findMany($entry->cells()->pluck('post_id'))->keyBy('id') : collect();
        $filled = $entry ? $entry->cells()->pluck('post_id', 'position') : collect();

        return response()->json(['data' => [
            'id' => $challenge->id,
            'group_id' => $challenge->group_id,
            'group_name' => $challenge->group->name,
            'ends_on' => $challenge->group->ends_on?->toDateString(),
            'is_open' => $challenge->group->takesPosts(),
            // One text for each language
            'prize' => $challenge->prize,
            'rules' => $challenge->rules,
            'is_allowed' => ! $challenge->hasPrize() || ! $fan->isMinor(),
            // Whoever plays already goes on, even once signIdol+ has ended
            'needs_plus' => ! $entry && $this->needsPlus($request),
            'state' => $entry?->state(),
            'line' => $entry ? $this->board->line($entry) : null,
            'cells' => array_map(fn (string $key, int $position) => [
                'key' => $key,
                'post' => $posts->has($filled->get($position))
                    ? (new PostResource($posts->get($filled->get($position))))->resolve($request)
                    : null,
            ], $challenge->cells, array_keys($challenge->cells)),
        ]]);
    }
}
