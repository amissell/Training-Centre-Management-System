<?php

namespace App\Support;

use InvalidArgumentException;

final class MadFormatter
{
    public static function format(string|int $amount, string $currency = 'MAD'): string
    {
        if ($currency !== 'MAD') {
            throw new InvalidArgumentException('The dashboard formatter accepts MAD values only.');
        }

        $amount = (string) $amount;
        if (! preg_match('/^(-?)([0-9]+)(?:\.([0-9]{1,2}))?$/', $amount, $parts)) {
            throw new InvalidArgumentException('Amount must be a decimal with at most two places.');
        }

        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $parts[2]);
        $fraction = str_pad($parts[3] ?? '', 2, '0');

        return ($parts[1] ?? '').'MAD '.$whole.'.'.$fraction;
    }
}
