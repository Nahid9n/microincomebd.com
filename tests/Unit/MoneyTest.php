<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_converts_and_formats_without_floats(): void
    {
        $this->assertSame(1250, Money::toMinor('12.5'));
        $this->assertSame(29, Money::toMinor('0.29'));
        $this->assertSame('BDT 1,234.05', Money::format(123405, 'BDT'));
        $this->assertSame(1000, Money::feeFor(9000, 1000));
    }
}
