<?php

namespace Tests\Unit;

use App\Support\Money;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_zero_decimal_currencies_without_a_fraction(): void
    {
        config(['shop.currency' => 'TZS']);

        $this->assertSame('TSh 15,000', Money::format(15000, 'TZS'));
    }

    public function test_formats_two_decimal_currencies_from_minor_units(): void
    {
        $this->assertSame('$12.50', str_replace('$ ', '$', Money::format(1250, 'USD')));
    }

    public function test_converts_between_major_and_minor_units(): void
    {
        $this->assertSame(1250, Money::toMinor(12.5, 'USD'));
        $this->assertSame(12.5, Money::toMajor(1250, 'USD'));
        $this->assertSame(15000, Money::toMinor('15000', 'TZS'));
    }

    public function test_rounds_instead_of_truncating_float_noise(): void
    {
        // 19.99 * 100 is 1998.9999999999998 in floating point.
        $this->assertSame(1999, Money::toMinor(19.99, 'USD'));
    }
}
