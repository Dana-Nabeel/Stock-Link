<?php

namespace App\Infrastructure\Ordering\Queries;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;

/**
 * Story 15: one order addressed to the supplier, with its lines and the store's note. Another supplier's order is null,
 * like an order that does not exist. Prices are those of submission time; the name and unit are the product's own.
 */
final readonly class IncomingOrderDetails
{
    public function __construct(private ConnectionInterface $db) {}

    /** @return array<string, mixed>|null */
    public function find(int $orderId, int $supplierUserId): ?array
    {
        $order = $this->db->table('orders')
            ->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
            ->join('stores', 'stores.id', '=', 'orders.store_id')
            ->where('orders.id', $orderId)
            ->where('suppliers.user_id', $supplierUserId)
            ->first(['orders.id', 'orders.reference_number', 'stores.business_name', 'orders.status', 'orders.created_at',
                'orders.total_amount', 'orders.notes']);

        return $order === null ? null : [
            'id' => (int) $order->id,
            'reference' => $order->reference_number,
            'business_name' => $order->business_name,
            'status' => $order->status,
            'created_at' => (new DateTimeImmutable($order->created_at, new DateTimeZone('UTC')))->format(DATE_ATOM),
            'total' => (string) $order->total_amount,
            'note' => $order->notes,
            'lines' => $this->lines($orderId),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function lines(int $orderId): array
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
