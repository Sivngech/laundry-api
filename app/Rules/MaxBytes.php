<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Limits a string by its size in bytes (not characters).
 *
 * bcrypt only uses the first 72 bytes of a password, so passwords longer than
 * that must be rejected. A Khmer character is 3 bytes in UTF-8, so 72 bytes is
 * about 24 Khmer characters, while plain ASCII allows 72 characters.
 */
class MaxBytes implements ValidationRule
{
    public function __construct(private readonly int $maxBytes)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > $this->maxBytes) {
            $fail("The :attribute must not be longer than {$this->maxBytes} bytes.");
        }
    }
}
