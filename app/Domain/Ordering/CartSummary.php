<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/**
 * AC 5.1: the cart grouped by supplier, with each line's subtotal, each supplier's subtotal and the grand total.
 * Amounts are worked out in whole cents, so 0.10 × 3 is exactly 0.30; 200 lines at the largest price and quantity
 * stay far below PHP_INT_MAX.
 */
final class CartSummary
{
    /**
     * The lines come in display order; a supplier's group takes the place of its first line.
     *
     * @param  list<array{supplier_id: int, business_name: string, id: int, product_id: int, name: string, unit: string, price: string, quantity: int}>  $lines
     * @return array{groups: list<array{supplier: array{id: int, business_name: string}, lines: list<array<string, int|string>>, subtotal: string}>, line_count: int, total: string}
     */
    public static function of(array $lines): array
    {
        $groups = [];
        $subtotals = [];
        foreach ($lines as $line) {
            $supplier = $line['supplier_id'];
            $cents = self::cents($line['price']) * $line['quantity'];
            $groups[$supplier] ??= ['supplier' => ['id' => $supplier, 'business_name' => $line['business_name']], 'lines' => []];
            $groups[$supplier]['lines'][] = [
                'id' => $line['id'],
                'product_id' => $line['product_id'],
                'name' => $line['name'],
                'unit' => $line['unit'],
                'price' => $line['price'],
                'quantity' => $line['quantity'],
                'subtotal' => self::amount($cents),
            ];
            $subtotals[$supplier] = ($subtotals[$supplier] ?? 0) + $cents;
        }

        $result = [];
        foreach ($groups as $supplier => $group) {
            $result[] = $group + ['subtotal' => self::amount($subtotals[$supplier])];
        }

        return ['groups' => $result, 'line_count' => count($lines), 'total' => self::amount(array_sum($subtotals))];
    }

    /** "12.50" → 1250. Prices are stored with exactly two decimals. */
    private static function cents(string $price): int
    {
        [$whole, $fraction] = explode('.', $price.'.');

        return (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private static function amount(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
