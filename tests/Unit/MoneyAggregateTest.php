<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyAggregateTest extends TestCase
{
    public function test_large_decimal_aggregates_use_integer_cent_strings_without_float_rounding(): void
    {
        $single = Money::aggregateCents('9999999999.99');
        $sum = Money::addCents($single, $single);

        $this->assertSame('1999999999998', $sum);
        $this->assertSame('19999999999.98', Money::decimalFromCents($sum));
        $this->assertSame('1999999999998', Money::aggregateCents('19999999999.98'));
    }

    public function test_signed_aggregate_operations_and_chart_percentages_are_exact(): void
    {
        $net = Money::subtractCents(Money::aggregateCents('15.00'), Money::aggregateCents('20.25'));

        $this->assertSame('-5.25', Money::decimalFromCents($net));
        $this->assertSame('10.00', Money::decimalFromCents(Money::addCents($net, '1525')));
        $this->assertSame(50, Money::percentageOf('999999999999', '1999999999998'));
    }
}
