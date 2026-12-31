<?php

namespace App\Http\Requests\Fan;

use App\Rules\CleanText;
use Illuminate\Foundation\Http\FormRequest;

class PublishPostRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'signature_id' => ['required', 'string', 'max:64'],
            'star_name' => ['required', 'string', 'max:100', new CleanText],
            'city' => ['nullable', 'string', 'max:80', new CleanText],
            // The event or the hashtags; its star and its city come by themselves
            'group_ids' => ['nullable', 'array', 'max:'.config()->integer('fans.groups_per_post')],
            'group_ids.*' => ['uuid'],
            'phrase' => ['nullable', 'string', 'max:'.config()->integer('fans.phrase_length'), new CleanText],
        ];
    }
}
