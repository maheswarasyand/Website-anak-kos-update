<?php

namespace App\Support;

final class IndonesianNumber
{
    public static function normalizeMoney(string|int|float|null $value): ?int
    {
        $rawValue = trim((string) $value);
        $digits = preg_replace('/\D/', '', $rawValue);

        if ($digits === null || $digits === '') {
            return null;
        }

        return str_starts_with($rawValue, '-') ? -(int) $digits : (int) $digits;
    }

    public static function formatMoney(string|int|float|null $value): string
    {
        if (is_numeric($value)) {
            return number_format((float) $value, 0, ',', '.');
        }

        $normalized = self::normalizeMoney($value);

        return $normalized === null ? '' : number_format($normalized, 0, ',', '.');
    }
}
