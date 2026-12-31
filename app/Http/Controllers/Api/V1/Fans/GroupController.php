<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Enums\GroupKind;
use App\Http\Resources\Fan\GroupResource;
use App\Http\Resources\Fan\PostResource;
use App\Http\Resources\Fan\ProfileResource;
use App\Models\FanGroup;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Rules\CleanText;
use App\Support\Like;
use App\Support\StarName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class GroupController extends FanController
{
    /**
     * The groups to look at first, or those a search finds
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:60']]);
        $fan = $this->fan($request);
        $key = StarName::key($request->string('q')->toString());

        if ($key !== '') {
            return response()->json(['data' => ['found' => GroupResource::collection(
                $this->groups($fan)
                    ->whereRaw("fan_groups.key like ? escape '!'", ['%'.Like::escape($key).'%'])
                    ->orderByDesc('posts_count')->orderBy('name')->limit(30)->get()
            )]]);
        }

        $events = $this->groups($fan)->where('kind', GroupKind::Event)
            ->whereDate('ends_on', '>=', today())->orderBy('starts_on')->limit(10)->get();

        return response()->json(['data' => [
            'events' => GroupResource::collection($events),
            'mine' => GroupResource::collection(
                $this->groups($fan)->whereHas('members', fn (Builder $members) => $members->whereKey($fan->id))
                    ->orderBy('name')->get()
            ),
            'popular' => GroupResource::collection(
                $this->groups($fan)->whereKeyNot($events->modelKeys())
                    ->whereHas('posts', fn (Builder $posts) => $posts->visibleTo($fan))
                    ->orderByDesc('posts_count')->orderBy('name')->limit(12)->get()
            ),
        ]]);
    }

    /** A hashtag; the one that already exists when another fan made it. */
    public function store(Request $request): JsonResponse
    {
        $request->merge(['name' => ltrim(trim($request->string('name')->toString()), '#')]);
        $request->validate(['name' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[\p{L}\p{N}]+$/u', new CleanText]]);
        $name = $request->string('name')->toString();
        $fan = $this->fan($request);

        $group = FanGroup::firstOrCreate(
            ['kind' => GroupKind::Tag, 'key' => StarName::key($name)],
            ['name' => $name, 'creator_id' => $fan->id]
        );
        $group->members()->syncWithoutDetaching([$fan->id]);

        // One that was closed by a person stays closed
        return (new GroupResource($this->groups($fan)->findOrFail($group->id)))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $fan = $this->fan($request);
        $group = $this->groups($fan)->findOrFail($id);
        $posts = fn () => $group->posts()->visibleTo($fan);

        return response()->json(['data' => [
            ...(new GroupResource($group))->toArray($request),
            // Who signs at the event at this time; never where exactly
            'signing_now' => $group->kind === GroupKind::Event
                ? $posts()->where('published_at', '>=', now()->subHours(config()->integer('fans.signing_now_hours')))
                    ->selectRaw('min(star_name) as star_name, count(*) as posts, max(published_at) as last_at')
                    ->groupBy('star_key')->orderByDesc('last_at')->limit(10)->toBase()->get()
                    ->map(fn (object $star) => ['star_name' => $star->star_name, 'posts_count' => (int) $star->posts])
                : [],
            // Where the star was seen this month
            'cities' => $group->kind === GroupKind::Star
                ? $posts()->whereNotNull('fan_posts.city')->where('published_at', '>=', now()->subDays(30))
                    ->selectRaw('fan_posts.city as name, count(*) as posts')
                    ->groupBy('fan_posts.city')->orderByDesc('posts')->limit(10)->toBase()->get()
                    ->map(fn (object $city) => ['name' => $city->name, 'posts_count' => (int) $city->posts])
                : [],
            'top_fans' => $group->kind === GroupKind::Event ? $this->topFans($group, $fan, $request) : [],
        ]]);
    }

    public function posts(Request $request, string $id): AnonymousResourceCollection
    {
        $fan = $this->fan($request);
        $group = $this->groups($fan)->findOrFail($id);

        return PostResource::collection(
            FanPost::query()->visibleTo($fan)->forDisplay($fan)
                ->whereHas('groups', fn (Builder $groups) => $groups->whereKey($group->id))
                // To choose a selfie for a challenge
                ->when($request->boolean('mine'), fn (Builder $posts) => $posts->where('fan_posts.profile_id', $fan->id))
                ->orderByDesc('published_at')->orderByDesc('id')
                ->cursorPaginate($this->pageSize())
        );
    }

    public function join(Request $request, string $id): Response
    {
        $fan = $this->fan($request);
        $this->groups($fan)->findOrFail($id)->members()->syncWithoutDetaching([$fan->id]);

        return response()->noContent();
    }

    public function leave(Request $request, string $id): Response
    {
        FanGroup::findOrFail($id)->members()->detach($this->fan($request)->id);

        return response()->noContent();
    }

    /**
     * @return Builder<FanGroup>
     */
    private function groups(FanProfile $fan): Builder
    {
        return FanGroup::query()->forDisplay($fan);
    }

    /**
     * The fans who met the most stars there
     *
     * @return array<int, array<string, mixed>>
     */
    private function topFans(FanGroup $group, FanProfile $fan, Request $request): array
    {
        $counts = $group->posts()->visibleTo($fan)
            ->where('fan_posts.status', 'visible')
            ->selectRaw('fan_posts.profile_id, count(distinct star_key) as stars')
            ->groupBy('fan_posts.profile_id')->orderByDesc('stars')->orderBy('fan_posts.profile_id')
            ->limit(5)->toBase()->pluck('stars', 'profile_id');
        $fans = FanProfile::findMany($counts->keys())->keyBy('id');

        return $counts->map(fn (mixed $stars, string $id) => [
            'fan' => (new ProfileResource($fans[$id]))->toArray($request),
            'is_me' => $id === $fan->id,
            'stars_count' => is_numeric($stars) ? (int) $stars : 0,
        ])->values()->all();
    }
}
