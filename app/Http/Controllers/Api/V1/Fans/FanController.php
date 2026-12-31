<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Http\Controllers\Controller;
use App\Models\FanPost;
use App\Models\FanProfile;
use Illuminate\Http\Request;
use LogicException;

abstract class FanController extends Controller
{
    /** The fan who asks, found by the middleware. */
    protected function fan(Request $request): FanProfile
    {
        $fan = $request->attributes->get('fan');

        return $fan instanceof FanProfile ? $fan : throw new LogicException('The route needs the fan middleware.');
    }

    /** A post this fan may see, or a 404 that does not tell that it exists. */
    protected function visiblePost(Request $request, string $id): FanPost
    {
        $fan = $this->fan($request);

        return FanPost::query()->visibleTo($fan)->forDisplay($fan)->findOrFail($id);
    }

    /** Another fan, or a 404 when one of the two blocked the other. */
    protected function meetable(Request $request, string $id): FanProfile
    {
        $fan = $this->fan($request);

        return FanProfile::query()->meetableBy($fan)->whereKeyNot($fan->id)->findOrFail($id);
    }

    protected function pageSize(): int
    {
        return config()->integer('fans.page_size');
    }
}
