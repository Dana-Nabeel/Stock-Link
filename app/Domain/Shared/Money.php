<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Amounts are worked out in whole cents, never in floats (coding standards section 2). A cart of 200 lines at the
 * largest price and quantity stays far below PHP_INT_MAX.
 */
final class Money
{
    /** "12.50" → 1250. Prices are stored with exactly two decimals. */
    public static function cents(string $price): int
    {
        [$whole, $fraction] = explode('.', $price.'.');

        return (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    /** 1250 → "12.50" */
    public static function format(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
