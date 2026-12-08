<?php

namespace Tests\Unit;

use App\Services\FeeCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FeeCalculatorTest extends TestCase
{
    /** The expected results table from the brief. */
    public static function briefCases(): array
    {
        return [
            'minimum amount'                  => ['10.00',   '2.00'],
            '3% is below the minimum'         => ['50.00',   '2.00'],
            '3% is a fraction over 2.00'      => ['66.67',   '2.00'],
            'regular 3%'                      => ['100.00',  '3.00'],
            'maximum amount'                  => ['1000.00', '30.00'],
        ];
    }

    #[Test]
    #[DataProvider('briefCases')]
    public function it_matches_the_expected_results_from_the_brief(string $amount, string $expectedFee): void
    {
        $fee = FeeCalculator::feeInCents(FeeCalculator::toCents($amount));

        $this->assertSame($expectedFee, FeeCalculator::toDecimal($fee));
    }

    #[Test]
    public function it_keeps_cents_instead_of_rounding_to_whole_dollars(): void
    {
        // Bug 3: the original returned 8 for 250 * 3% = 7.50
        $this->assertSame(750, FeeCalculator::feeInCents(25000));
    }

    #[Test]
    public function it_rounds_half_a_cent_up(): void
    {
        // 250.50 * 3% = 7.515 → 7.52
        $this->assertSame(752, FeeCalculator::feeInCents(25050));
    }

    #[Test]
    public function it_applies_the_minimum_fee_just_below_the_threshold(): void
    {
        // 66.66 * 3% = 1.9998 → the minimum fee of 2.00 applies (bug 2)
        $this->assertSame(200, FeeCalculator::feeInCents(6666));
    }

    #[Test]
    public function it_uses_3_percent_just_above_the_threshold(): void
    {
        // 67.00 * 3% = 2.01 → 3% applies, not the minimum
        $this->assertSame(201, FeeCalculator::feeInCents(6700));
    }

    #[Test]
    public function it_converts_between_decimal_strings_and_cents_exactly(): void
    {
        $this->assertSame(6667, FeeCalculator::toCents('66.67'));
        $this->assertSame(29, FeeCalculator::toCents('0.29'));   // a float would give 28.999…
        $this->assertSame('66.67', FeeCalculator::toDecimal(6667));
        $this->assertSame('0.05', FeeCalculator::toDecimal(5));
    }
}