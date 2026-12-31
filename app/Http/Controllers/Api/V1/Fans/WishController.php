<?php

namespace App\Http\Controllers\Api\V1\Fans;

use App\Http\Resources\Fan\WishResource;
use App\Models\FanWish;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class WishController extends FanController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return WishResource::collection($this->fan($request)->wishes()->latest()->limit(100)->get());
    }

    /** "I want them too": the star of this post gets an empty place on the wall. */
    public function store(Request $request, string $id): JsonResponse
    {
        $post = $this->visiblePost($request, $id);
        $wish = FanWish::updateOrCreate(
            ['profile_id' => $this->fan($request)->id, 'star_key' => $post->star_key],
            ['star_name' => $post->star_name, 'city' => $post->city, 'seen_at' => $post->published_at],
        );

        return (new WishResource($wish))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->fan($request)->wishes()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
