<?php

namespace App\Infrastructure\Ordering\Queries;

use Illuminate\Database\ConnectionInterface;

/**
 * Story 8: one order the store sent, with its lines, its own note and its timeline. Another store's order is null, like
 * an order that does not exist (AC 8.3).
 */
final readonly class OrderDetails
{
    public function __construct(
        private ConnectionInterface $db,
        private OrderLines $lines,
        private OrderTimeline $timeline,
    ) {}

    /** @return array<string, mixed>|null */
    public function find(int $orderId, int $storeUserId): ?array
    {
        $order = $this->db->table('orders')
            ->join('stores', 'stores.id', '=', 'orders.store_id')
            ->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
            ->where('orders.id', $orderId)
            ->where('stores.user_id', $storeUserId)
            ->first(['orders.id', 'orders.reference_number', 'suppliers.business_name', 'orders.status',
                'orders.total_amount', 'orders.notes']);

        return $order === null ? null : [
            'id' => (int) $order->id,
            'reference' => $order->reference_number,
            'business_name' => $order->business_name,
            'status' => $order->status,
            'total' => (string) $order->total_amount,
            'note' => $order->notes,
            'lines' => $this->lines->of($orderId),
            'timeline' => $this->timeline->of($orderId),
        ];
    }
}
