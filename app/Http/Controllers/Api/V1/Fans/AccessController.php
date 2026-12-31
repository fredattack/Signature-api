<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Http\Resources\Fan\PersonResource;
use App\Http\Resources\Fan\ProfileResource;
use App\Models\FanLink;
use App\Models\FanProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Who may see the wall of whom. Only the owner of a wall can open it. */
class AccessController extends FanController
{
    public function index(Request $request): JsonResponse
    {
        $fan = $this->fan($request);

        return response()->json(['data' => [
            // They ask to see this wall
            'requests' => $this->people($fan, 'owner_id', 'requester', false),
            // They see this wall
            'viewers' => $this->people($fan, 'owner_id', 'requester', true),
            // This fan sees their wall
            'walls' => $this->people($fan, 'requester_id', 'owner', true),
            // This fan asked and waits
            'asked' => $this->people($fan, 'requester_id', 'owner', false),
        ]]);
    }

    public function ask(Request $request, string $id): PersonResource
    {
        $other = $this->meetable($request, $id);
        FanLink::firstOrCreate(['owner_id' => $other->id, 'requester_id' => $this->fan($request)->id]);

        return new PersonResource($other);
    }

    /** Cancel a request, or stop seeing a wall. */
    public function leave(Request $request, string $id): Response
    {
        FanLink::where(['owner_id' => $id, 'requester_id' => $this->fan($request)->id])->delete();

        return response()->noContent();
    }

    public function accept(Request $request, string $id): Response
    {
        $other = $this->meetable($request, $id);
        FanLink::where(['owner_id' => $this->fan($request)->id, 'requester_id' => $other->id])->firstOrFail()
            ->update(['accepted_at' => now()]);

        return response()->noContent();
    }

    /** Refuse a request, or close the wall again. The other fan is not told. */
    public function refuse(Request $request, string $id): Response
    {
        FanLink::where(['owner_id' => $this->fan($request)->id, 'requester_id' => $id])->delete();

        return response()->noContent();
    }

    /**
     * @param  'requester'|'owner'  $other
     */
    private function people(FanProfile $fan, string $mine, string $other, bool $isAccepted): AnonymousResourceCollection
    {
        return ProfileResource::collection(
            FanLink::with($other)
                ->where($mine, $fan->id)
                ->when($isAccepted, fn (Builder $links) => $links->whereNotNull('accepted_at'), fn (Builder $links) => $links->whereNull('accepted_at'))
                ->whereIn($other.'_id', FanProfile::query()->meetableBy($fan)->select('id'))
                ->latest()
                ->get()
                ->pluck($other)
        );
    }
}
