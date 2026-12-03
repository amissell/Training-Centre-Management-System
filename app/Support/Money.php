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
}
