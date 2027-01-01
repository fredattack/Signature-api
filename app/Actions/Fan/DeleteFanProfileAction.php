<?php

namespace App\Actions\Fan;

use App\Models\FanProfile;
use App\Services\Fans\PostImageService;

class DeleteFanProfileAction
{
    public function __construct(private readonly PostImageService $images) {}

    /** The other tables follow through their foreign keys. */
    public function execute(FanProfile $fan): void
    {
        $fan->delete();
        $this->images->deleteAllOf($fan->user_id);
    }
}
