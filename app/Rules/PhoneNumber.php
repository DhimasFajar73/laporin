<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (!is_string($value) && !is_numeric($value)) {
            $fail('Nomor telepon tidak valid.');
            return;
        }

        $phone = trim((string) $value);

        if (!preg_match('/^\+?[0-9\s\-().]+$/', $phone)) {
            $fail('Nomor telepon hanya boleh berisi angka, spasi, tanda hubung, atau awalan +.');
            return;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            $fail('Nomor telepon harus terdiri dari 10 sampai 15 digit angka.');
            return;
        }

        if (strlen($phone) > 30) {
            $fail('Nomor telepon maksimal 30 karakter.');
        }
    }
}
