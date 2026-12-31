<?php

namespace App\Http\Requests\Fan;

use App\Enums\Audience;
use App\Models\FanProfile;
use App\Rules\CleanText;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFanProfileRequest extends FormRequest
{
    /** A pseudo pasted with its @ or its address is still a pseudo. */
    protected function prepareForValidation(): void
    {
        foreach (['instagram', 'tiktok', 'facebook'] as $network) {
            if (is_string($this->input($network))) {
                $pseudo = preg_replace('#^(https?://)?(www\.)?(instagram|tiktok|facebook)\.com/#i', '', trim($this->input($network)));
                $this->merge([$network => mb_strtolower(trim((string) $pseudo, '@/ ')) ?: null]);
            }
        }
    }

    /**
     * The settings that open a profile to everyone are refused to a minor.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $fan = $this->attributes->get('fan');
        $isMinor = $fan instanceof FanProfile && $fan->isMinor();
        $pseudo = ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[a-z0-9_.-]+$/'];

        return [
            'city' => ['sometimes', 'nullable', 'string', 'max:80', new CleanText],
            'instagram' => $pseudo,
            'tiktok' => $pseudo,
            'facebook' => $pseudo,
            'is_searchable' => ['sometimes', 'boolean', ...($isMinor ? ['declined'] : [])],
            'audience' => ['sometimes', $isMinor ? 'in:'.Audience::Accepted->value : 'in:everyone,accepted'],
        ];
    }
}
