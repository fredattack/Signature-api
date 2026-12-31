<?php

namespace App\Http\Requests\Invitation;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvitationCodeRequest extends FormRequest
{
    /**
     * The password is checked before, by the middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'used' => ['required', 'boolean'],
        ];
    }
}
