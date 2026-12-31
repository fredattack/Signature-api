<?php

namespace App\Http\Resources\Fan;

use App\Models\FanNotice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NoticeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FanNotice $notice */
        $notice = $this->resource;

        return [
            'id' => $notice->id,
            'post_id' => $notice->post_id,
            'kind' => $notice->kind->value,
            'reason' => $notice->reason?->value,
            'star_name' => $notice->star_name,
            'is_read' => $notice->read_at !== null,
            'can_be_contested' => $notice->canBeContested(),
            'is_contested' => $notice->contested_at !== null,
            'created_at' => $notice->created_at?->toISOString(),
        ];
    }
}
