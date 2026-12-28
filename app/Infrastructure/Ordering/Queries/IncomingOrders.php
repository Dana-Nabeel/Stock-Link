<?php

namespace App\Infrastructure\Ordering\Queries;

use Illuminate\Database\ConnectionInterface;

/** The supplier's incoming orders (AC 7.1): newest first, 50 a page, with nothing of the store but its business name. */
final readonly class IncomingOrders
{
    public const int PER_PAGE = 50;

    public function __construct(private ConnectionInterface $db) {}

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public function page(int $supplierUserId, int $page): array
    {
        $own = $this->db->table('orders')
            ->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
            ->where('suppliers.user_id', $supplierUserId);

        $total = (clone $own)->count();
        $items = $page < 1 ? [] : (clone $own)
            ->join('stores', 'stores.id', '=', 'orders.store_id')
            ->orderByDesc('orders.created_at')->orderByDesc('orders.id')
            ->forPage($page, self::PER_PAGE)
            ->get(['orders.id', 'orders.reference_number', 'stores.business_name', 'orders.status', 'orders.total_amount'])
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'reference' => $row->reference_number,
                'business_name' => $row->business_name,
                'status' => $row->status,
                'total' => (string) $row->total_amount,
            ])
            ->all();

        return ['items' => array_values($items), 'total' => $total];
    }
}
