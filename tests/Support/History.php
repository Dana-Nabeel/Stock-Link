<?php

namespace Tests\Support;

use App\Domain\Shared\Money;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Story 8 helpers: a store's stored orders with a timeline that names who acted and when, written with the query
 * builder. The store sends the order at `$at`, the supplier takes each next step ten minutes after the one before, and
 * an expired order is cancelled by nobody after 72 hours.
 */
final class History
{
    public const string BASE = '/api/orders';

    /** The statuses an order went through after `pending`. */
    private const array PATHS = [
        'pending' => [],
        'confirmed' => ['confirmed'],
        'ready' => ['confirmed', 'ready'],
        'completed' => ['confirmed', 'ready', 'completed'],
        'rejected' => ['rejected'],
        'cancelled' => ['cancelled'],
    ];

    /**
     * Returns the order's id. Lines are stored in the given order, at the product's current price.
     *
     * @param  array<int, int>  $lines  product id => quantity
     * @param  array<string, mixed>  $last  columns of the last status change, to replace the usual ones
     */
    public static function order(int $supplierRow, int $storeRow, array $lines, string $status = 'pending',
        ?string $note = null, ?DateTimeInterface $at = null, array $last = []): int
    {
        $at = Carbon::instance($at ?? now());
        $prices = DB::table('products')->whereIn('id', array_keys($lines))->pluck('price', 'id');
        $number = DB::table('orders')->count() + 1;
        $submission = DB::table('order_submissions')->insertGetId([
            'store_id' => $storeRow, 'idempotency_key' => "history-order-{$number}", 'note_hash' => hash('sha256', (string) $note),
            'created_at' => $at,
        ]);
        $items = [];
        $total = 0;
        foreach ($lines as $product => $quantity) {
            $subtotal = Money::cents((string) $prices[$product]) * $quantity;
            $total += $subtotal;
            $items[] = ['product_id' => $product, 'supplier_id' => $supplierRow, 'quantity' => $quantity,
                'unit_price' => $prices[$product], 'subtotal' => Money::format($subtotal)];
        }
        $id = DB::table('orders')->insertGetId([
            'submission_id' => $submission, 'store_id' => $storeRow, 'supplier_id' => $supplierRow,
            'reference_number' => self::reference($number), 'status' => $status, 'total_amount' => Money::format($total),
            'notes' => $note, 'created_at' => $at,
        ]);
        DB::table('order_items')->insert(array_map(fn (array $item) => ['order_id' => $id] + $item, $items));
        self::timeline($id, $supplierRow, $storeRow, $status, $at, $last);

        return $id;
    }

    /** The reference of the nth stored order: an old date, so it never meets one that a submission gets today. */
    public static function reference(int $number): string
    {
        return 'SL-20200102-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    /** @param  array<string, mixed>  $last */
    private static function timeline(int $order, int $supplierRow, int $storeRow, string $status, Carbon $at, array $last): void
    {
        $supplier = DB::table('suppliers')->where('id', $supplierRow)->value('user_id');
        $changes = [[
            'from_status' => null, 'to_status' => 'pending', 'changed_at' => $at,
            'changed_by' => DB::table('stores')->where('id', $storeRow)->value('user_id'),
            'reason_code' => null, 'reason_text' => null,
        ]];
        foreach (self::PATHS[$status] as $step => $to) {
            $expired = $to === 'cancelled';
            $changes[] = [
                'from_status' => $changes[$step]['to_status'], 'to_status' => $to,
                'changed_at' => $expired ? $at->copy()->addHours(72) : $at->copy()->addMinutes(10 * ($step + 1)),
                'changed_by' => $expired ? null : $supplier,
                'reason_code' => ['rejected' => 'supplier_reason', 'cancelled' => 'expired'][$to] ?? null,
                'reason_text' => $to === 'rejected' ? 'Out of stock until next week' : null,
            ];
        }
        $changes[] = $last + array_pop($changes);
        foreach ($changes as $change) {
            DB::table('order_status_changes')->insert(['order_id' => $order] + $change);
        }
    }
}
