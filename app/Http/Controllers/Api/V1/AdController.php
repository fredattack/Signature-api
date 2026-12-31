<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AdController extends Controller
{
    /** Which ads the app may show. Public: many fans have no account. */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'wall' => config('ads.wall'),
                'opening' => config('ads.opening'),
            ],
        ]);
    }
}
