<?php

namespace App\Http\Resources\Fan;

use App\Models\FanGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FanGroup $group */
        $group = $this->resource;

        return [
            'id' => $group->id,
            'kind' => $group->kind->value,
            'name' => $group->name,
            'city' => $group->city,
            'starts_on' => $group->starts_on?->toDateString(),
            'ends_on' => $group->ends_on?->toDateString(),
            'posts_count' => $group->posts_count ?? 0,
            'members_count' => $group->members_count ?? 0,
            'is_member' => (bool) $group->is_member,
            'takes_posts' => $group->takesPosts(),
            'challenge_id' => $group->challenge?->id,
        ];
    }
}
