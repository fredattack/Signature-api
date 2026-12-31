<?php

namespace App\Http\Requests\Fan;

use App\Enums\ReportReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'post_id' => ['nullable', 'uuid', 'required_without_all:profile_id,group_id'],
            'profile_id' => ['nullable', 'uuid', 'required_without_all:post_id,group_id'],
            'group_id' => ['nullable', 'uuid', 'required_without_all:post_id,profile_id'],
            'reason' => ['required', Rule::in(ReportReason::choices())],
            'details' => ['nullable', 'string', 'max:500'],
        ];
    }
}
