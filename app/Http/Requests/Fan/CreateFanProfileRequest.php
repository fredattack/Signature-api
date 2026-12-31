<?php

namespace App\Http\Requests\Fan;

use App\Rules\CleanText;
use Illuminate\Foundation\Http\FormRequest;

class CreateFanProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => mb_strtolower(trim($this->input('username')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $youngest = today()->subYears(config()->integer('fans.minimum_age'))->toDateString();

        return [
            'username' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9_.]{2,19}$/', new CleanText, 'unique:fan_profiles,username'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:'.$youngest],
            'city' => ['nullable', 'string', 'max:80', new CleanText],
        ];
    }
}
