<?php

namespace App\Actions\Fan;

use App\Actions\Signature\GetSignatureAction;
use App\Enums\PostStatus;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Models\Signature;
use App\Services\Fans\PostImageService;
use App\Support\StarName;
use Illuminate\Validation\ValidationException;

class PublishPostAction
{
    public function __construct(
        private readonly GetSignatureAction $find,
        private readonly PostImageService $images,
        private readonly JoinGroupsAction $join,
    ) {}

    /**
     * Show a signed selfie to the other fans
     *
     * Publishing the same one again gives back the first post, so that a phone
     * can retry after a lost connection.
     *
     * @param  array{signature_id: string, star_name: string, city?: string|null, phrase?: string|null, group_ids?: array<int, string>|null}  $data
     *
     * @throws ValidationException
     */
    public function execute(FanProfile $fan, array $data): FanPost
    {
        if (! $fan->hasAcceptedRules()) {
            throw ValidationException::withMessages(['rules' => ['Accept the rules before publishing.']]);
        }

        $signature = $this->find->execute($fan->user_id, $data['signature_id']);

        return FanPost::firstWhere('signature_id', $signature->id) ?? $this->create($fan, $signature, $data);
    }

    /**
     * @param  array{star_name: string, city?: string|null, phrase?: string|null, group_ids?: array<int, string>|null}  $data
     */
    private function create(FanProfile $fan, Signature $signature, array $data): FanPost
    {
        $groups = $this->join->allowed($data['group_ids'] ?? []);

        $post = FanPost::create([
            ...$this->images->copy($signature),
            'profile_id' => $fan->id,
            'signature_id' => $signature->id,
            'star_name' => $data['star_name'],
            'star_key' => StarName::key($data['star_name']),
            'city' => $data['city'] ?? null,
            'phrase' => $data['phrase'] ?? null,
            'status' => config()->boolean('fans.review_pictures') ? PostStatus::Pending : PostStatus::Visible,
            'published_at' => now(),
        ]);
        $this->join->execute($post, $groups);

        return $post;
    }
}
