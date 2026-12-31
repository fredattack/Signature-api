<?php

namespace App\Http\Resources\Fan;

use App\Enums\GroupKind;
use App\Models\FanGroup;
use App\Models\FanPost;
use App\Models\FanProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FanPost $post */
        $post = $this->resource;
        $viewer = $request->attributes->get('fan');
        $isMine = $viewer instanceof FanProfile && $viewer->id === $post->profile_id;

        return [
            'id' => $post->id,
            'fan' => new ProfileResource($post->profile),
            'is_mine' => $isMine,
            // Only its fan can see a post that is not visible
            'status' => $post->status->value,
            'star_name' => $post->star_name,
            'city' => $post->city,
            // Its star and its city are already named above
            'groups' => $post->groups->whereIn('kind', [GroupKind::Event, GroupKind::Tag])->values()
                ->map(fn (FanGroup $group) => ['id' => $group->id, 'kind' => $group->kind->value, 'name' => $group->name]),
            'star_group_id' => $post->groups->firstWhere('kind', GroupKind::Star)?->id,
            'phrase' => $post->phrase,
            'image_width' => $post->image_width,
            'image_height' => $post->image_height,
            'claps_count' => $post->claps_count ?? 0,
            'is_clapped' => (bool) $post->is_clapped,
            'is_wished' => (bool) $post->is_wished,
            'published_at' => $post->published_at?->toISOString(),
        ];
    }
}
