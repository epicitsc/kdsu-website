<?php

namespace App\Rules;

use App\Support\LinkResolver;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Only http(s) URLs or site-relative paths – never javascript:, data:, //host, etc. */
class SafeUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! LinkResolver::isSafeUrl($value)) {
            $fail('Please enter a web address starting with https:// or a path starting with /.');
        }
    }
}
