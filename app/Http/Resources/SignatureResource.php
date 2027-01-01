<?php

namespace App\Http\Resources;

use App\Models\Signature;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SignatureResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Signature $signature */
        $signature = $this->resource;

        return [
            'id' => $signature->id,
            'client_id' => $signature->client_id,
            'name' => $signature->name,
            'description' => $signature->description,
            'drawing' => $signature->drawing,
            'has_photo' => $signature->photo_path !== null,
            'image_width' => $signature->image_width,
            'image_height' => $signature->image_height,
            'file_size' => $signature->file_size,
            'mime_type' => $signature->mime_type,
            'capture_date' => $signature->capture_date?->toISOString(),
            'created_at' => $signature->created_at?->toISOString(),
            'updated_at' => $signature->updated_at?->toISOString(),
        ];
    }
}
