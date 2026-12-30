<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Waitlist\JoinWaitlistAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Waitlist\JoinWaitlistRequest;
use Illuminate\Http\JsonResponse;

class WaitlistController extends Controller
{
    /**
     * Join the waitlist. The answer does not tell whether the address was already on it.
     */
    public function store(JoinWaitlistRequest $request, JoinWaitlistAction $action): JsonResponse
    {
        $action->execute($request->string('email')->toString(), app()->getLocale());

        return response()->json(['message' => 'This address will be told about the release.'], 202);
    }
}
