<?php

namespace App\Rules;

use App\Support\VideoEmbed;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class VideoUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || VideoEmbed::embedUrl($value) === null) {
            $fail('Please paste a valid YouTube or Vimeo video link.');
        }
    }
}
