<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Actions\Fan\BlockFanAction;
use App\Actions\Fan\ContestNoticeAction;
use App\Actions\Fan\ReportAction;
use App\Http\Requests\Fan\ReportRequest;
use App\Http\Resources\Fan\NoticeResource;
use App\Http\Resources\Fan\ProfileResource;
use App\Models\FanBlock;
use App\Models\FanGroup;
use App\Models\FanProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SafetyController extends FanController
{
    public function report(ReportRequest $request, ReportAction $report): JsonResponse
    {
        /** @var array{post_id?: string|null, profile_id?: string|null, group_id?: string|null, reason: string, details?: string|null} $data */
        $data = $request->validated();
        $post = isset($data['post_id']) ? $this->visiblePost($request, $data['post_id']) : null;
        $group = isset($data['group_id']) ? FanGroup::query()->open()->findOrFail($data['group_id']) : null;
        $profile = match (true) {
            $post !== null => $post->profile,
            $group !== null => $group->creator,
            default => $this->meetable($request, $data['profile_id'] ?? ''),
        };

        $report->execute($this->fan($request), $profile, $post, $group, $data['reason'], $data['details'] ?? null);

        return response()->json(['data' => ['is_hidden' => $post?->refresh()->status->value === 'hidden']], 201);
    }

    public function blocked(Request $request): AnonymousResourceCollection
    {
        return ProfileResource::collection(
            FanBlock::with('blocked')->where('blocker_id', $this->fan($request)->id)->latest()->get()->pluck('blocked')
        );
    }

    public function block(Request $request, string $id, BlockFanAction $block): Response
    {
        $fan = $this->fan($request);
        // Not through meetable(): both may block each other
        $block->execute($fan, FanProfile::whereKeyNot($fan->id)->findOrFail($id));

        return response()->noContent();
    }

    public function unblock(Request $request, string $id): Response
    {
        FanBlock::where('blocker_id', $this->fan($request)->id)->where('blocked_id', $id)->delete();

        return response()->noContent();
    }

    /** The decisions about this fan; reading them marks them as read. */
    public function notices(Request $request): AnonymousResourceCollection
    {
        $notices = $this->fan($request)->notices()->latest()->limit(50)->get();
        $this->fan($request)->notices()->whereNull('read_at')->update(['read_at' => now()]);

        return NoticeResource::collection($notices);
    }

    public function contest(Request $request, string $id, ContestNoticeAction $contest): NoticeResource
    {
        $request->validate(['details' => ['required', 'string', 'max:500']]);

        return new NoticeResource($contest->execute(
            $this->fan($request),
            $this->fan($request)->notices()->findOrFail($id),
            $request->string('details')->toString(),
        ));
    }
}
