<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Melengkapi rule "email" bawaan yang masih menerima domain tanpa akhiran,
 * misalnya nama@gmail.
 */
class EmailDomain implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Alamat tanpa "@" sudah ditangani rule "email".
        if (!is_string($value) || !str_contains($value, '@')) {
            return;
        }

        if (!preg_match('/@[^@\s]+\.[a-z0-9-]{2,}$/i', trim($value))) {
            $fail('Domain email belum lengkap. Contoh: nama@gmail.com.');
        }
    }
}
