<?php

namespace App\Infrastructure\Ordering\Queries;

use App\Domain\Ordering\ReasonCode;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;

/**
 * The timeline of one order, oldest first (AC 8.2). An entry names the actor's role and business name only (spec 4.1
 * "Response fields"); `system` acts when nobody did. Only a text the supplier wrote for the store is returned as the
 * reason. The caller has checked who may read the order.
 */
final readonly class OrderTimeline
{
    public function __construct(private ConnectionInterface $db) {}

    /** @return list<array<string, mixed>> */
    public function of(int $orderId): array
    {
        return $this->db->table('order_status_changes')
            ->leftJoin('users', 'users.id', '=', 'order_status_changes.changed_by')
            ->leftJoin('stores', 'stores.user_id', '=', 'users.id')
            ->leftJoin('suppliers', 'suppliers.user_id', '=', 'users.id')
            ->where('order_status_changes.order_id', $orderId)
            // One order's changes are written one after another, so the id keeps two steps of the same second in order.
            ->orderBy('order_status_changes.id')
            ->get(['order_status_changes.to_status', 'order_status_changes.changed_at', 'users.role',
                'stores.business_name as store_name', 'suppliers.business_name as supplier_name',
                'order_status_changes.reason_code', 'order_status_changes.reason_text'])
            ->map(fn (object $change) => [
                'status' => $change->to_status,
                'changed_at' => (new DateTimeImmutable($change->changed_at, new DateTimeZone('UTC')))->format(DATE_ATOM),
                'actor_role' => $change->role ?? 'system',
                'actor_business_name' => $change->store_name ?? $change->supplier_name,
                'reason_code' => $change->reason_code,
                'reason_text' => $change->reason_code === ReasonCode::SupplierReason->value ? $change->reason_text : null,
            ])
            ->values()
            ->all();
    }
}
