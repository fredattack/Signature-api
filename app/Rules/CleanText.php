<?php

namespace App\Rules;

use App\Services\Fans\TextFilter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CleanText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && ! app(TextFilter::class)->accepts($value)) {
            $fail('The :attribute contains something that cannot be published.');
        }
    }
}
