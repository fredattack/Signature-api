<?php

namespace App\Http\Resources\Fan;

use App\Models\FanWish;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WishResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FanWish $wish */
        $wish = $this->resource;

        return [
            'id' => $wish->id,
            'star_name' => $wish->star_name,
            'city' => $wish->city,
            'seen_at' => $wish->seen_at?->toISOString(),
        ];
    }
}
