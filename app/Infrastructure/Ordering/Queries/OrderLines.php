<?php

namespace App\Infrastructure\Ordering\Queries;

use Illuminate\Database\ConnectionInterface;

/**
 * The lines of one order in the order they were stored (Stories 8 and 15). Quantities and prices are those of
 * submission time; the name and unit are the product's own. The caller has checked who may read the order.
 */
final readonly class OrderLines
{
    public function __construct(private ConnectionInterface $db) {}

    /** @return list<array<string, mixed>> */
    public function of(int $orderId): array
    {
        return $this->db->table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('order_items.order_id', $orderId)
            ->orderBy('order_items.id')
            ->get(['products.name', 'products.unit', 'order_items.quantity', 'order_items.unit_price', 'order_items.subtotal'])
            ->map(fn (object $line) => [
                'product_name' => $line->name,
                'unit' => $line->unit,
                'quantity' => (int) $line->quantity,
                'unit_price' => (string) $line->unit_price,
                'subtotal' => (string) $line->subtotal,
            ])
            ->values()
            ->all();
    }
}
