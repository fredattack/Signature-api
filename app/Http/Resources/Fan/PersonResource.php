<?php

namespace App\Http\Resources\Fan;

use App\Models\FanLink;
use App\Models\FanPost;
use App\Models\FanProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A fan seen by another one, with where the request for their wall is. */
class PersonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FanProfile $fan */
        $fan = $this->resource;
        /** @var FanProfile $viewer */
        $viewer = $request->attributes->get('fan');

        $link = FanLink::where(['owner_id' => $fan->id, 'requester_id' => $viewer->id])->first();
        $asked = FanLink::where(['owner_id' => $viewer->id, 'requester_id' => $fan->id])->first();
        $showsAccounts = ! $fan->isMinor() || $link?->accepted_at;
        $posts = FanPost::query()->visibleTo($viewer)->where('profile_id', $fan->id);

        return [
            'id' => $fan->id,
            'username' => $fan->username,
            'city' => $showsAccounts ? $fan->city : null,
            'instagram' => $showsAccounts ? $fan->instagram : null,
            'tiktok' => $showsAccounts ? $fan->tiktok : null,
            'facebook' => $showsAccounts ? $fan->facebook : null,
            // What this fan may see of them
            'access' => $link ? ($link->accepted_at ? 'accepted' : 'asked') : 'none',
            // Whether they asked to see the wall of this fan
            'asks_me' => $asked !== null && $asked->accepted_at === null,
            'sees_me' => $asked?->accepted_at !== null,
            'posts_count' => (clone $posts)->count(),
            'stars_count' => $posts->distinct()->count('star_key'),
        ];
    }
}
