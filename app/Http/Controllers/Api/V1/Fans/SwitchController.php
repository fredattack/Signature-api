<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SwitchController extends Controller
{
    /** Public: the offer of signIdol+ names the fans only once they are open. */
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => ['is_open' => config()->boolean('fans.enabled')]]);
    }
}
