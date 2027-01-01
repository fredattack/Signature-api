<?php

namespace App\Actions\Fan;

use App\Models\FanProfile;
use App\Services\Fans\PostImageService;
use Illuminate\Support\Facades\DB;

class DeleteFanProfileAction
{
    public function __construct(private readonly PostImageService $images) {}

    /**
     * The other tables follow through their foreign keys. The birth date stays
     * with the account: it is given once, and protects a minor who comes back.
     */
    public function execute(FanProfile $fan): void
    {
        DB::transaction(function () use ($fan): void {
            $fan->user()->firstOrFail()->forceFill(['fan_birth_date' => $fan->birth_date])->save();
            $fan->delete();
        });
        $this->images->deleteAllOf($fan->user_id);
    }
}
