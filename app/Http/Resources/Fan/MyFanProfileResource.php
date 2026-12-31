<?php

namespace App\Http\Resources\Fan;

use App\Models\FanLink;
use App\Models\FanProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MyFanProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FanProfile $fan */
        $fan = $this->resource;

        return [
            'id' => $fan->id,
            'username' => $fan->username,
            'city' => $fan->city,
            'instagram' => $fan->instagram,
            'tiktok' => $fan->tiktok,
            'facebook' => $fan->facebook,
            'is_minor' => $fan->isMinor(),
            'is_searchable' => $fan->is_searchable,
            'audience' => $fan->audience->value,
            'invite_code' => $fan->invite_code,
            'has_accepted_rules' => $fan->hasAcceptedRules(),
            'rules_version' => config('fans.rules_version'),
            'is_suspended' => $fan->suspended_at !== null,
            'pending_requests' => FanLink::where('owner_id', $fan->id)->whereNull('accepted_at')
                ->whereIn('requester_id', FanProfile::query()->meetableBy($fan)->select('id'))->count(),
            'unread_notices' => $fan->notices()->whereNull('read_at')->count(),
        ];
    }
}
