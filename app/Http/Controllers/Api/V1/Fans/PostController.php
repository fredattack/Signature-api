<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Actions\Fan\DeletePostAction;
use App\Actions\Fan\PublishPostAction;
use App\Http\Requests\Fan\PublishPostRequest;
use App\Http\Resources\Fan\PostResource;
use App\Models\FanClap;
use App\Models\FanPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostController extends FanController
{
    /**
     * The feed: the newest selfies of all the fans this one may see
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $fan = $this->fan($request);

        return PostResource::collection(
            FanPost::query()
                ->visibleTo($fan)
                ->forDisplay($fan)
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->cursorPaginate($this->pageSize())
        );
    }

    public function show(Request $request, string $id): PostResource
    {
        return new PostResource($this->visiblePost($request, $id));
    }

    public function image(Request $request, string $id): StreamedResponse
    {
        $path = $this->visiblePost($request, $id)->image_path;
        abort_unless(Storage::exists($path), 404);

        // A post can be withdrawn: the phone keeps its copy for five minutes only
        return Storage::response($path, headers: ['Cache-Control' => 'private, max-age=300']);
    }

    public function store(PublishPostRequest $request, PublishPostAction $publish): JsonResponse
    {
        /** @var array{signature_id: string, star_name: string, city?: string|null, phrase?: string|null, group_ids?: array<int, string>|null} $data */
        $data = $request->validated();
        $post = $publish->execute($this->fan($request), $data);

        return (new PostResource($this->visiblePost($request, $post->id)))->response()->setStatusCode(201);
    }

    /** Withdraw a selfie: it stays on the wall of its fan only. */
    public function destroy(Request $request, string $id, DeletePostAction $delete): Response
    {
        $delete->execute($this->fan($request)->posts()->findOrFail($id));

        return response()->noContent();
    }

    public function clap(Request $request, string $id): Response
    {
        FanClap::firstOrCreate([
            'post_id' => $this->visiblePost($request, $id)->id,
            'profile_id' => $this->fan($request)->id,
        ]);

        return response()->noContent();
    }

    public function unclap(Request $request, string $id): Response
    {
        FanClap::where('post_id', $id)->where('profile_id', $this->fan($request)->id)->delete();

        return response()->noContent();
    }
}
