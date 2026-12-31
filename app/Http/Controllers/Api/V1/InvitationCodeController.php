<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invitation\UpdateInvitationCodeRequest;
use App\Http\Resources\InvitationCodeResource;
use App\Models\InvitationCode;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InvitationCodeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return InvitationCodeResource::collection(InvitationCode::orderBy('id')->get());
    }

    /**
     * Mark a code as used, or as free again. Marking it twice keeps the first date.
     */
    public function update(UpdateInvitationCodeRequest $request, InvitationCode $code): InvitationCodeResource
    {
        $code->update(['used_at' => $request->boolean('used') ? $code->used_at ?? now() : null]);

        return new InvitationCodeResource($code);
    }
}
