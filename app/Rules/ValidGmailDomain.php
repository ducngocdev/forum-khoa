<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidGmailDomain implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($attribute !== 'email' || !\is_string($value)) {
            return;
        }

        $atPosition = \strrpos($value, '@');

        if ($atPosition === false) {
            return;
        }

        $domain = \strtolower(\substr($value, $atPosition + 1));

        foreach (\explode('.', $domain) as $label) {
            if (\levenshtein($label, 'gmail') <= 1 && $domain !== 'gmail.com') {
                $fail('Địa chỉ Gmail không đúng. Hãy dùng tên miền chính xác @gmail.com.');

                return;
            }
        }
    }
}
