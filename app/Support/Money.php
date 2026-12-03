<?php

namespace App\Support;

use App\Exceptions\BusinessRuleViolation;

final class Money
{
    public static function cents(string|int $amount): int
    {
        $amount = (string) $amount;

        if (! preg_match('/^(?:0|[1-9][0-9]{0,9})(?:\.([0-9]{1,2}))?$/', $amount, $matches)) {
            throw new BusinessRuleViolation('Amount must be a non-negative decimal with at most two places.');
        }

        $parts = explode('.', $amount, 2);
        $whole = (int) $parts[0];
        $fraction = str_pad($parts[1] ?? '', 2, '0');

        return ($whole * 100) + (int) $fraction;
    }

    public static function signedCents(string|int $amount): int
    {
        $amount = (string) $amount;
        $negative = str_starts_with($amount, '-');
        $absolute = $negative ? substr($amount, 1) : $amount;
        $cents = self::cents($absolute);

        return $negative ? -$cents : $cents;
    }

    public static function decimal(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Convert a DECIMAL aggregate to an arbitrary-size signed integer-cent string. */
    public static function aggregateCents(string|int $amount): string
    {
        $amount = (string) $amount;
        if (! preg_match('/^(-?)([0-9]+)(?:\.([0-9]{1,2}))?$/', $amount, $parts)) {
            throw new BusinessRuleViolation('Aggregate amount must be a decimal with at most two places.');
        }

        $whole = ltrim($parts[2], '0') ?: '0';
        $fraction = str_pad($parts[3] ?? '', 2, '0');

        return self::normalizeSigned(($parts[1] ?? '').$whole.$fraction);
    }

    /** Add arbitrary-size integer-cent strings without floating-point conversion. */
    public static function addCents(string|int $left, string|int $right): string
    {
        [$leftSign, $leftMagnitude] = self::splitSigned(self::normalizeSigned((string) $left));
        [$rightSign, $rightMagnitude] = self::splitSigned(self::normalizeSigned((string) $right));

        if ($leftSign === $rightSign) {
            return self::normalizeSigned($leftSign.self::addUnsigned($leftMagnitude, $rightMagnitude));
        }

        $comparison = self::compareUnsigned($leftMagnitude, $rightMagnitude);
        if ($comparison === 0) {
            return '0';
        }

        if ($comparison > 0) {
            return self::normalizeSigned($leftSign.self::subtractUnsigned($leftMagnitude, $rightMagnitude));
        }

        return self::normalizeSigned($rightSign.self::subtractUnsigned($rightMagnitude, $leftMagnitude));
    }

    public static function subtractCents(string|int $left, string|int $right): string
    {
        $right = self::normalizeSigned((string) $right);
        $negated = str_starts_with($right, '-') ? substr($right, 1) : '-'.$right;

        return self::addCents($left, $negated);
    }

    public static function compareCents(string|int $left, string|int $right): int
    {
        $left = self::normalizeSigned((string) $left);
        $right = self::normalizeSigned((string) $right);
        [$leftSign, $leftMagnitude] = self::splitSigned($left);
        [$rightSign, $rightMagnitude] = self::splitSigned($right);

        if ($leftSign !== $rightSign) {
            return $leftSign === '-' ? -1 : 1;
        }

        $comparison = self::compareUnsigned($leftMagnitude, $rightMagnitude);

        return $leftSign === '-' ? -$comparison : $comparison;
    }

    public static function maxZeroCents(string|int $cents): string
    {
        $cents = self::normalizeSigned((string) $cents);

        return str_starts_with($cents, '-') ? '0' : $cents;
    }

    public static function decimalFromCents(string|int $cents): string
    {
        $cents = self::normalizeSigned((string) $cents);
        [$sign, $magnitude] = self::splitSigned($cents);
        $magnitude = str_pad($magnitude, 3, '0', STR_PAD_LEFT);
        $whole = ltrim(substr($magnitude, 0, -2), '0') ?: '0';
        $fraction = substr($magnitude, -2);

        return $sign.$whole.'.'.$fraction;
    }

    /** Integer-only percentage used to scale chart bars. */
    public static function percentageOf(string|int $value, string|int $maximum): int
    {
        $value = self::absolute(self::normalizeSigned((string) $value));
        $maximum = self::absolute(self::normalizeSigned((string) $maximum));
        if ($maximum === '0') {
            return 0;
        }

        $target = self::multiplySmall($value, 100);
        $low = 0;
        $high = 100;
        while ($low < $high) {
            $middle = intdiv($low + $high + 1, 2);
            if (self::compareUnsigned(self::multiplySmall($maximum, $middle), $target) <= 0) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        return $low;
    }

    /** Round a positive cents-times-minutes result to cents, half up. */
    public static function hourlyCents(int $rateCents, int $minutes): int
    {
        return intdiv(($rateCents * $minutes) + 30, 60);
    }

    /** Round a combined hourly + student amount once, half up. */
    public static function combinedCents(int $hourlyRateCents, int $minutes, int $studentRateCents, int $students): int
    {
        $numerator = ($hourlyRateCents * $minutes) + ($studentRateCents * $students * 60);

        return intdiv($numerator + 30, 60);
    }

    private static function normalizeSigned(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $digits = ltrim($negative ? substr($value, 1) : $value, '0') ?: '0';

        return $digits === '0' ? '0' : ($negative ? '-'.$digits : $digits);
    }

    /** @return array{string, string} */
    private static function splitSigned(string $value): array
    {
        return str_starts_with($value, '-') ? ['-', substr($value, 1)] : ['', $value];
    }

    private static function absolute(string $value): string
    {
        return str_starts_with($value, '-') ? substr($value, 1) : $value;
    }

    private static function compareUnsigned(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0';
        $right = ltrim($right, '0') ?: '0';
        if (strlen($left) !== strlen($right)) {
            return strlen($left) <=> strlen($right);
        }

        return strcmp($left, $right) <=> 0;
    }

    private static function addUnsigned(string $left, string $right): string
    {
        $i = strlen($left) - 1;
        $j = strlen($right) - 1;
        $carry = 0;
        $result = '';
        while ($i >= 0 || $j >= 0 || $carry > 0) {
            $sum = ($i >= 0 ? (int) $left[$i--] : 0) + ($j >= 0 ? (int) $right[$j--] : 0) + $carry;
            $result = (string) ($sum % 10).$result;
            $carry = intdiv($sum, 10);
        }

        return $result;
    }

    /** Subtract unsigned strings where left is greater than or equal to right. */
    private static function subtractUnsigned(string $left, string $right): string
    {
        $i = strlen($left) - 1;
        $j = strlen($right) - 1;
        $borrow = 0;
        $result = '';
        while ($i >= 0) {
            $digit = (int) $left[$i--] - $borrow - ($j >= 0 ? (int) $right[$j--] : 0);
            $borrow = $digit < 0 ? 1 : 0;
            $result = (string) ($digit < 0 ? $digit + 10 : $digit).$result;
        }

        return ltrim($result, '0') ?: '0';
    }

    private static function multiplySmall(string $value, int $factor): string
    {
        if ($factor === 0 || $value === '0') {
            return '0';
        }

        $carry = 0;
        $result = '';
        for ($i = strlen($value) - 1; $i >= 0; $i--) {
            $product = ((int) $value[$i] * $factor) + $carry;
            $result = (string) ($product % 10).$result;
            $carry = intdiv($product, 10);
        }
        while ($carry > 0) {
            $result = (string) ($carry % 10).$result;
            $carry = intdiv($carry, 10);
        }

        return $result;
    }
}
