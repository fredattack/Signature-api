<?php

namespace App\Actions\Fan;

use App\Enums\GroupKind;
use App\Models\FanGroup;
use App\Models\FanPost;
use App\Support\StarName;
use Illuminate\Validation\ValidationException;

class JoinGroupsAction
{
    /**
     * The groups a fan may add to a new post
     *
     * @param  array<int, string>  $ids
     * @return array<int, string>
     *
     * @throws ValidationException
     */
    public function allowed(array $ids): array
    {
        $groups = FanGroup::query()->open()->findMany($ids)->filter(fn (FanGroup $group) => $group->takesPosts());

        if ($groups->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['group_ids' => ['This group does not take selfies any more.']]);
        }

        return $groups->modelKeys();
    }

    /**
     * Its star and its city make their own groups
     *
     * @param  array<int, string>  $ids
     */
    public function execute(FanPost $post, array $ids): void
    {
        $post->groups()->sync(array_filter([
            ...$ids,
            $this->named(GroupKind::Star, $post->star_name),
            $post->city ? $this->named(GroupKind::City, $post->city) : null,
        ]));
    }

    private function named(GroupKind $kind, string $name): string
    {
        return FanGroup::firstOrCreate(['kind' => $kind, 'key' => StarName::key($name)], ['name' => $name])->id;
    }
}
