<?php

namespace App\Http\Resources;

use App\Models\InvitationCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InvitationCode
 */
class InvitationCodeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'used_at' => $this->used_at?->toIso8601String(),
        ];
    }
}
