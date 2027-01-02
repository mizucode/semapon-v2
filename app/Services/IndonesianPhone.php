<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IndonesianPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || self::canonical($value) === null) {
            $fail('Gunakan nomor HP Indonesia yang valid, misalnya 081234567890 atau +62 812-3456-7890.');
        }
    }

    public static function national(?string $value): string
    {
        $value = trim((string) $value);
        $compact = preg_replace('/[\s().-]+/', '', $value);

        if (preg_match('/^(?:\+?62)?0?(8[0-9]*)$/D', $compact, $matches)) {
            return $matches[1];
        }

        return $value;
    }

    public static function canonical(?string $value): ?string
    {
        $number = self::national($value);

        return preg_match('/^8[1-9][0-9]{7,10}$/D', $number) ? '62'.$number : null;
    }

    public static function display(?string $value): string
    {
        $number = self::canonical($value);
        if (! $number) {
            return (string) $value;
        }

        $local = substr($number, 2);
        $prefixLength = strlen($local) === 12 ? 4 : 3;
        $middleLength = intdiv(strlen($local) - $prefixLength, 2);

        return '+62 '.substr($local, 0, $prefixLength).'-'.substr($local, $prefixLength, $middleLength).'-'.substr($local, $prefixLength + $middleLength);
    }

    /** @return list<string> */
    public static function variants(string $value): array
    {
        $local = self::national($value);
        if (! preg_match('/^8[0-9]*$/D', $local)) {
            return [trim($value)];
        }

        return [$local, '0'.$local, '62'.$local, '+62'.$local];
    }
}
