<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Http\Resources\Fan\PersonResource;
use App\Http\Resources\Fan\PostResource;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class PeopleController extends FanController
{
    /**
     * Search by pseudo, here or on another network. The adults who agreed to
     * be found only; a minor gives their code instead.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['q' => ['required', 'string', 'max:60']]);
        $name = Str::lower(ltrim(trim($request->string('q')->toString()), '@'));
        // Fewer letters would let someone read the whole list
        abort_if(mb_strlen($name) < 3, 422, 'Write at least three letters.');

        $start = Like::escape($name).'%';
        $fan = $this->fan($request);

        return PersonResource::collection(
            FanProfile::query()
                ->meetableBy($fan)
                ->whereKeyNot($fan->id)
                ->where('is_searchable', true)
                ->whereDate('birth_date', '<=', FanProfile::adultBirthDate())
                ->where(function (Builder $any) use ($start): void {
                    foreach (['username', 'instagram', 'tiktok', 'facebook'] as $column) {
                        $any->orWhereRaw("$column like ? escape '!'", [$start]);
                    }
                })
                ->orderBy('username')
                ->limit(20)
                ->get()
        );
    }

    /** Whoever was given the code, spoken or sent. */
    public function byCode(Request $request, string $code): PersonResource
    {
        $fan = $this->fan($request);

        return new PersonResource(
            FanProfile::query()->meetableBy($fan)->whereKeyNot($fan->id)->where('invite_code', Str::upper($code))->firstOrFail()
        );
    }

    public function show(Request $request, string $id): PersonResource
    {
        return new PersonResource($this->meetable($request, $id));
    }

    /**
     * The wall of a fan: all of it once accepted, only the last selfie before,
     * and nothing at all when they publish for accepted fans only
     */
    public function posts(Request $request, string $id): AnonymousResourceCollection
    {
        $fan = $this->fan($request);
        $other = $this->meetable($request, $id);
        $posts = FanPost::query()
            ->visibleTo($fan)
            ->forDisplay($fan)
            ->where('fan_posts.profile_id', $other->id)
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        return PostResource::collection(
            $other->hasAccepted($fan) ? $posts->cursorPaginate($this->pageSize()) : $posts->limit(1)->get()
        );
    }
}
