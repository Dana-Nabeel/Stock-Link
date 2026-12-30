<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\NewOrderLine;
use App\Domain\Ordering\NewSubmission;
use App\Domain\Ordering\OrderReference;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\PlacedOrder;
use App\Domain\Ordering\Ports\SubmissionRepository;
use App\Domain\Ordering\Submission;
use App\Domain\Ordering\SubmissionLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/** Submissions and orders, always reached through the store of the logged-in user (threat model 6, "Spoofing"). */
final readonly class DatabaseSubmissionRepository implements SubmissionRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function find(int $storeUserId, string $key): ?Submission
    {
        $row = $this->db->table('order_submissions')
            ->join('stores', 'stores.id', '=', 'order_submissions.store_id')
            ->where('stores.user_id', $storeUserId)
            ->where('order_submissions.idempotency_key', $key)
            ->first(['order_submissions.id', 'order_submissions.note_hash']);

        return $row === null ? null : new Submission((string) $row->note_hash, $this->orders((int) $row->id), true);
    }

    /**
     * `FOR SHARE` on all four tables: a price, stock, product or supplier account cannot change until the commit. A store
     * that was deactivated while this submission waited for its lock has nothing to send (Story 11); its session is
     * already closed, so the next request logs it out.
     */
    public function lines(int $storeId): array
    {
        return $this->db->table('cart_items')
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->join('suppliers', 'suppliers.id', '=', 'products.supplier_id')
            ->join('users', 'users.id', '=', 'suppliers.user_id')
            ->where('cart_items.store_id', $storeId)
            ->whereExists(fn (Builder $owner) => $owner->from('stores')
                ->join('users as owners', 'owners.id', '=', 'stores.user_id')
                ->whereColumn('stores.id', 'cart_items.store_id')
                ->where('owners.status', 'active'))
            ->orderBy('products.id')
            ->sharedLock()
            ->get(['cart_items.id', 'cart_items.product_id', 'products.supplier_id', 'products.name', 'cart_items.quantity',
                'cart_items.price_seen', 'products.price', 'products.stock_quantity', 'products.is_active',
                'suppliers.approval_status', 'users.status'])
            ->map(fn (object $row) => new SubmissionLine(
                (int) $row->id,
                (int) $row->product_id,
                (int) $row->supplier_id,
                (string) $row->name,
                (int) $row->quantity,
                (string) $row->price_seen,
                (string) $row->price,
                (int) $row->stock_quantity,
                $row->is_active && $row->approval_status === 'approved' && $row->status === 'active',
            ))
            ->values()
            ->all();
    }

    public function refreshPrice(int $lineId, string $price): void
    {
        $this->db->table('cart_items')->where('id', $lineId)->update(['price_seen' => $price, 'updated_at' => now()]);
    }

    /** One statement that locks the day's row, so two submissions never get the same number. */
    public function reserveReferences(string $day, int $count): ?int
    {
        $row = $this->db->selectOne(
            'INSERT INTO order_reference_counters AS counters (day, last_value) VALUES (?, ?)
             ON CONFLICT (day) DO UPDATE SET last_value = counters.last_value + EXCLUDED.last_value
             WHERE counters.last_value + EXCLUDED.last_value <= ?
             RETURNING last_value',
            [$day, $count, OrderReference::MAX_PER_DAY],
            false,
        );

        return $row === null ? null : (int) $row->last_value - $count + 1;
    }

    public function create(NewSubmission $submission): array
    {
        $id = (int) $this->db->table('order_submissions')->insertGetId([
            'store_id' => $submission->storeId,
            'idempotency_key' => $submission->key,
            'note_hash' => $submission->noteHash,
            'created_at' => $submission->at,
        ]);
        foreach ($submission->orders as $order) {
            $orderId = (int) $this->db->table('orders')->insertGetId([
                'submission_id' => $id,
                'store_id' => $submission->storeId,
                'supplier_id' => $order->supplierId,
                'reference_number' => $order->reference,
                'status' => OrderStatus::Pending->value,
                'total_amount' => $order->total,
                'notes' => $submission->note,
                'created_at' => $submission->at,
            ]);
            $this->db->table('order_items')->insert(array_map(fn (NewOrderLine $line) => [
                'order_id' => $orderId,
                'product_id' => $line->productId,
                'supplier_id' => $order->supplierId,
                'quantity' => $line->quantity,
                'unit_price' => $line->unitPrice,
                'subtotal' => $line->subtotal,
            ], $order->lines));
            $this->db->table('order_status_changes')->insert([
                'order_id' => $orderId,
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'changed_by' => $submission->storeUserId,
                'changed_at' => $submission->at,
            ]);
        }

        return $this->orders($id);
    }

    public function emptyCart(int $storeId): void
    {
        $this->db->table('cart_items')->where('store_id', $storeId)->delete();
    }

    /** @return list<PlacedOrder> */
    private function orders(int $submissionId): array
    {
        return $this->db->table('orders')
            ->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
            ->where('orders.submission_id', $submissionId)
            ->orderBy('orders.id')
            ->get(['orders.id', 'suppliers.user_id', 'orders.reference_number', 'suppliers.business_name', 'orders.total_amount'])
            ->map(fn (object $row) => new PlacedOrder((int) $row->id, (int) $row->user_id, (string) $row->reference_number,
                (string) $row->business_name, (string) $row->total_amount))
            ->values()
            ->all();
    }
}
