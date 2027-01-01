<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Actions\Fan\CreateFanProfileAction;
use App\Actions\Fan\DeleteFanProfileAction;
use App\Http\Requests\Fan\CreateFanProfileRequest;
use App\Http\Requests\Fan\UpdateFanProfileRequest;
use App\Http\Resources\Fan\MyFanProfileResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfileController extends FanController
{
    public function show(Request $request): MyFanProfileResource
    {
        return new MyFanProfileResource($this->fan($request));
    }

    public function store(CreateFanProfileRequest $request, CreateFanProfileAction $create): JsonResponse
    {
        /** @var array{username: string, birth_date: string, city?: string|null} $data */
        $data = $request->validated();
        /** @var User $user */
        $user = $request->user();

        return (new MyFanProfileResource($create->execute($user, $data)))->response()->setStatusCode(201);
    }

    public function update(UpdateFanProfileRequest $request): MyFanProfileResource
    {
        $fan = $this->fan($request);
        $fan->update($request->validated());

        return new MyFanProfileResource($fan);
    }

    /**
     * Leave the fans: the profile, its posts and all that goes with them. The
     * selfies stay on the wall. Suspended, a fan withdraws their posts one by
     * one: a new profile would undo the suspension.
     */
    public function destroy(Request $request, DeleteFanProfileAction $delete): Response
    {
        $fan = $this->fan($request);
        abort_if($fan->suspended_at !== null, 403);
        $delete->execute($fan);

        return response()->noContent();
    }

    /** A new invite code: the one already given stops working. */
    public function renewInviteCode(Request $request, CreateFanProfileAction $create): MyFanProfileResource
    {
        $fan = $this->fan($request);
        $fan->update(['invite_code' => $create->inviteCode()]);

        return new MyFanProfileResource($fan);
    }

    /** The fan read the rules: asked once, before the first publication. */
    public function acceptRules(Request $request): MyFanProfileResource
    {
        $request->validate(['version' => ['required', 'integer', 'in:'.config()->integer('fans.rules_version')]]);

        $fan = $this->fan($request);
        $fan->update(['rules_version' => $request->integer('version'), 'rules_accepted_at' => now()]);

        return new MyFanProfileResource($fan);
    }
}
