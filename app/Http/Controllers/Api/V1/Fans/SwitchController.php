<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SwitchController extends Controller
{
    /** Public: the tab also shows to a fan without an account, who can open one there. */
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => ['is_open' => config()->boolean('fans.enabled')]]);
    }
}
