<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Catalog\ProductFields;
use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\Ports\AccountOrders;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

final readonly class DatabaseAccountOrders implements AccountOrders
{
    public function __construct(private ConnectionInterface $db) {}

    public function lockOpen(int $userId): array
    {
        // A submission holds its store's row until it commits (DatabaseCartRepository::lockStore). One sent to a
        // supplier holds the supplier's user row, which the change of status has already waited for.
        $this->db->table('stores')->where('user_id', $userId)->lockForUpdate()->value('id');

        return $this->db->table('orders')
            ->join('stores', 'stores.id', '=', 'orders.store_id')
            ->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
            ->where(fn (Builder $either) => $either->where('stores.user_id', $userId)->orWhere('suppliers.user_id', $userId))
            ->whereIn('orders.status', [OrderStatus::Pending->value, OrderStatus::Confirmed->value, OrderStatus::Ready->value])
            ->orderBy('orders.id')
            ->lock('for update of orders')
            ->get(['orders.id', 'orders.reference_number', 'orders.status', 'orders.created_at',
                'stores.user_id as store_user_id', 'suppliers.user_id as supplier_user_id'])
            ->map(fn (object $row) => new IncomingOrder((int) $row->id, (string) $row->reference_number, OrderStatus::from($row->status),
                new DateTimeImmutable($row->created_at, new DateTimeZone('UTC')), (int) $row->store_user_id, (int) $row->supplier_user_id))
            ->values()
            ->all();
    }

    public function returnStock(array $orderIds): void
    {
        $units = $this->db->table('order_items')
            ->whereIn('order_id', $orderIds)
            ->groupBy('product_id')
            ->orderBy('product_id')
            ->selectRaw('product_id, SUM(quantity) AS quantity')
            ->pluck('quantity', 'product_id');
        foreach ($units as $productId => $quantity) {
            // The supplier may have restocked meanwhile; above the maximum the CHECK would stop the whole deactivation.
            $this->db->update('UPDATE products SET stock_quantity = LEAST(stock_quantity + ?, ?), updated_at = ? WHERE id = ?',
                [(int) $quantity, ProductFields::STOCK_MAX, now(), $productId]);
        }
    }
}
