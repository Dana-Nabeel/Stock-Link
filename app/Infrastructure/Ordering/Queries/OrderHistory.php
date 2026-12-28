<?php

namespace App\Infrastructure\Ordering\Queries;

use Illuminate\Database\ConnectionInterface;

/** The orders a store sent (AC 8.1): newest first, 50 a page, with nothing of the supplier but its business name. */
final readonly class OrderHistory
{
    public const int PER_PAGE = 50;

    public function __construct(private ConnectionInterface $db) {}

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public function page(int $storeUserId, int $page): array
    {
        $own = $this->db->table('orders')
            ->join('stores', 'stores.id', '=', 'orders.store_id')
            ->where('stores.user_id', $storeUserId);

        $total = (clone $own)->count();
        $items = $page < 1 ? [] : (clone $own)
            ->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
            ->orderByDesc('orders.created_at')->orderByDesc('orders.id')
            ->forPage($page, self::PER_PAGE)
            ->get(['orders.id', 'orders.reference_number', 'suppliers.business_name', 'orders.status', 'orders.total_amount'])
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
