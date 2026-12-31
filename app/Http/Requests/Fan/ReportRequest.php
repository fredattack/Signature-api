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
            'post_id' => ['nullable', 'uuid', 'required_without:profile_id'],
            'profile_id' => ['nullable', 'uuid', 'required_without:post_id'],
            'reason' => ['required', Rule::in(ReportReason::choices())],
            'details' => ['nullable', 'string', 'max:500'],
        ];
    }
}
