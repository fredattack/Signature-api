<?php

namespace App\Http\Resources\Fan;

use App\Models\FanProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FanProfile $fan */
        $fan = $this->resource;

        // Nothing here tells the age, nor why someone is not in the search
        return [
            'id' => $fan->id,
            'username' => $fan->username,
            'city' => $fan->isMinor() ? null : $fan->city,
        ];
    }
}
