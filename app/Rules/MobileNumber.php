<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Saudi mobile (0501234567, 501234567, +966501234567, 00966501234567) or an
 * international number in E.164 form (+971501234567, 00447911123456).
 * `normalize()` returns the canonical form that is stored.
 */
class MobileNumber implements ValidationRule
{
    private const SAUDI = '/^(?:\+966|966)?0?(5\d{8})$/';

    private const INTERNATIONAL = '/^\+[1-9]\d{7,14}$/';

    public static function normalize(string $value): string
    {
        $value = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $value = preg_replace('/[\s\-().\x{200E}\x{200F}]/u', '', $value) ?? '';

        if (str_starts_with($value, '00')) {
            $value = '+'.substr($value, 2);
        }

        return preg_match(self::SAUDI, $value, $m) ? '+966'.$m[1] : $value;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $number = is_string($value) ? self::normalize($value) : '';

        if (! preg_match(self::INTERNATIONAL, $number)) {
            $fail(__('contact.phone_invalid'));
        }
    }
}
