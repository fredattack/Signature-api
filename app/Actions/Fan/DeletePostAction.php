<?php

namespace App\Actions\Fan;

use App\Models\FanPost;
use App\Services\Fans\PostImageService;

class DeletePostAction
{
    public function __construct(private readonly PostImageService $images) {}

    /** Withdraw a post: out of the feed, out of the groups, and its copy erased. */
    public function execute(FanPost $post): void
    {
        $post->delete();
        $this->images->delete($post);
    }
}
