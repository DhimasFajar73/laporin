<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    /**
     * Semua syarat yang kurang disebutkan dalam satu pesan agar user tidak
     * perlu mengirim form berkali-kali.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value)) {
            $fail('Password tidak valid.');
            return;
        }

        $kurang = array_keys(array_filter([
            'minimal 8 karakter' => strlen($value) < 8,
            'maksimal 72 karakter' => strlen($value) > 72,
            'mengandung huruf besar' => !preg_match('/[A-Z]/', $value),
            'mengandung huruf kecil' => !preg_match('/[a-z]/', $value),
            'mengandung angka' => !preg_match('/[0-9]/', $value),
        ]));

        if ($kurang !== []) {
            $fail('Password harus ' . implode(', ', $kurang) . '.');
        }
    }
}
