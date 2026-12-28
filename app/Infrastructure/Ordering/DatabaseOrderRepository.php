<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\Ports\OrderRepository;
use App\Domain\Ordering\StatusChange;
use App\Domain\Ordering\StockShortage;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

final readonly class DatabaseOrderRepository implements OrderRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function findForSupplier(int $orderId, int $supplierUserId): ?IncomingOrder
    {
        $row = $this->orders()->where('orders.id', $orderId)->where('suppliers.user_id', $supplierUserId)->first();

        return $row === null ? null : self::order($row);
    }

    /** `SKIP LOCKED`: the supplier who is deciding on an order right now also handles its expiry (AC 7.14). */
    public function lockPendingCreatedUntil(DateTimeImmutable $time, int $limit): array
    {
        return $this->orders()
            ->where('orders.status', OrderStatus::Pending->value)
            ->where('orders.created_at', '<=', $time)
            ->orderBy('orders.created_at')->orderBy('orders.id')
            ->limit($limit)
            ->lock('for update of orders skip locked')
            ->get()
            ->map(self::order(...))
            ->values()
            ->all();
    }

    public function changeStatus(IncomingOrder $order, StatusChange $change): bool
    {
        $changed = $this->db->table('orders')
            ->where('id', $order->id)
            ->where('status', $order->status->value)
            ->update(['status' => $change->to->value]);
        if ($changed !== 1) {
            return false;
        }
        $this->db->table('order_status_changes')->insert([
            'order_id' => $order->id,
            'from_status' => $order->status->value,
            'to_status' => $change->to->value,
            'changed_by' => $change->actorId,
            'reason_code' => $change->reasonCode?->value,
            'reason_text' => $change->reasonText,
            'changed_at' => $change->at,
        ]);

        return true;
    }

    public function takeStock(int $orderId): array
    {
        $shortages = [];
        $lines = $this->db->table('order_items')->where('order_id', $orderId)->orderBy('product_id')->get(['product_id', 'quantity']);
        foreach ($lines as $line) {
            $product = $this->db->table('products')->where('id', $line->product_id);
            $taken = (clone $product)->where('stock_quantity', '>=', $line->quantity)
                ->decrement('stock_quantity', $line->quantity, ['updated_at' => now()]);
            if ($taken !== 1) {
                $now = $product->first(['name', 'stock_quantity']);
                $shortages[] = new StockShortage((int) $line->product_id, (string) $now?->name, (int) $now?->stock_quantity, (int) $line->quantity);
            }
        }

        return $shortages;
    }

    private function orders(): Builder
    {
        return $this->db->table('orders')
            ->join('stores', 'stores.id', '=', 'orders.store_id')
            ->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
            ->select(['orders.id', 'orders.reference_number', 'orders.status', 'orders.created_at',
                'stores.user_id as store_user_id', 'suppliers.user_id as supplier_user_id']);
    }

    private static function order(object $row): IncomingOrder
    {
        return new IncomingOrder((int) $row->id, (string) $row->reference_number, OrderStatus::from($row->status),
            new DateTimeImmutable($row->created_at, new DateTimeZone('UTC')), (int) $row->store_user_id, (int) $row->supplier_user_id);
    }
}
