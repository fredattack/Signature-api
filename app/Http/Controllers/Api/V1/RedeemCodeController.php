<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Subscription\RedeemCodeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\RedeemCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class RedeemCodeController extends Controller
{
    /** One month of signIdol+ against a code. */
    public function __invoke(RedeemCodeRequest $request, RedeemCodeAction $action): UserResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $refusal = $action->execute($user, $request->string('code')->toString());

        if ($refusal) {
            return response()->json(['message' => 'This code was not redeemed.', 'code' => $refusal], 422);
        }

        return new UserResource($user);
    }
}
