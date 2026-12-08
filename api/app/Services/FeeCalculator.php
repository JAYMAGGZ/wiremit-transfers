<?php

namespace App\Services;

/**
 * Calculates Wiremit's transfer fee: 3% of the amount,
 * with a minimum fee of USD 2.00.
 *
 * All arithmetic is done in integer cents to avoid floating-point errors.
 */
class FeeCalculator
{
    public const FEE_PERCENT = 3;
    public const MIN_FEE_CENTS = 200; // USD 2.00

    /**
     * Fee for an amount, both in cents.
     * Rounds half a cent up (e.g. 7.515 → 7.52).
     */
    public static function feeInCents(int $amountCents): int
    {
        $fee = intdiv($amountCents * self::FEE_PERCENT + 50, 100);

        return max($fee, self::MIN_FEE_CENTS);
    }

    /**
     * Convert a decimal string like "66.67" to cents (6667) without using floats.
     * Assumes the amount has at most 2 decimal places (enforced by validation).
     */
    public static function toCents(string $amount): int
    {
        return (int) bcmul($amount, '100', 0);
    }

    /**
     * Convert cents back to a decimal string: 6667 → "66.67".
     */
    public static function toDecimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}