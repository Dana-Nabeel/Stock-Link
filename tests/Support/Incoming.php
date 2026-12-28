<?php

namespace Tests\Support;

use App\Domain\Shared\Money;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Process\Process;

/** Stories 7 and 15 helpers: stored orders in each status, the supplier's requests, and two-connection races. */
final class Incoming
{
    public const string BASE = '/api/supplier/orders';

    /** The statuses an order went through before each status. */
    private const array PATHS = [
        'pending' => [],
        'confirmed' => ['confirmed'],
        'ready' => ['confirmed', 'ready'],
        'completed' => ['confirmed', 'ready', 'completed'],
        'rejected' => ['rejected'],
        'cancelled' => ['cancelled'],
    ];

    /**
     * An order with its lines and timeline, written with the query builder; returns its id. Lines are stored in the
     * given order, at the product's current price.
     *
     * @param  array<int, int>  $lines  product id => quantity
     */
    public static function order(int $supplierRow, int $storeRow, array $lines, string $status = 'pending',
        ?string $note = null, ?DateTimeInterface $at = null): int
    {
        $at ??= now();
        $prices = DB::table('products')->whereIn('id', array_keys($lines))->pluck('price', 'id');
        $number = DB::table('orders')->count() + 1;
        $submission = DB::table('order_submissions')->insertGetId([
            'store_id' => $storeRow, 'idempotency_key' => "stored-order-{$number}", 'note_hash' => hash('sha256', (string) $note),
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
        $from = null;
        foreach (['pending', ...self::PATHS[$status]] as $to) {
            DB::table('order_status_changes')->insert([
                'order_id' => $id, 'from_status' => $from, 'to_status' => $to, 'changed_by' => null,
                'reason_code' => ['rejected' => 'supplier_reason', 'cancelled' => 'expired'][$to] ?? null,
                'reason_text' => $to === 'rejected' ? 'Out of stock' : null, 'changed_at' => $at,
            ]);
            $from = $to;
        }

        return $id;
    }

    /** The reference of the nth order stored by order(). */
    public static function reference(int $number): string
    {
        return 'SL-20261227-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    /** @param  'confirmation'|'rejection'|'readiness'|'completion'  $action */
    public static function act(?string $session, int|string $order, string $action, array $body = []): TestResponse
    {
        return Reviews::post($session, self::BASE."/{$order}/{$action}", $body);
    }

    public static function status(int $order): string
    {
        return (string) DB::table('orders')->where('id', $order)->value('status');
    }

    public static function stock(int $product): int
    {
        return (int) DB::table('products')->where('id', $product)->value('stock_quantity');
    }

    /** @return array<string, mixed> the newest entry of the order's timeline, without its ids */
    public static function lastChange(int $order): array
    {
        return (array) DB::table('order_status_changes')->where('order_id', $order)->orderByDesc('id')
            ->first(['from_status', 'to_status', 'changed_by', 'reason_code', 'reason_text', 'changed_at']);
    }

    /** @return list<array{user: int, type: string, data: array<string, mixed>}> every stored notification, by user */
    public static function told(): array
    {
        return DB::table('notifications')->orderBy('notifiable_id')->get()
            ->map(fn (object $row) => ['user' => (int) $row->notifiable_id, 'type' => $row->type, 'data' => json_decode($row->data, true)])
            ->all();
    }

    /** Everything a status change can write, to prove "nothing changes". */
    public static function snapshot(): array
    {
        return array_map(fn (string $table) => DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            ['orders', 'order_items', 'order_status_changes', 'products', 'notifications']);
    }

    /**
     * The forced interleaving of spec 4.0: `$first` runs in an open transaction, a child process starts and blocks on
     * a lock, `$then` runs while it waits, the transaction commits, and the child finishes.
     *
     * @param  list<string|int>  $child  arguments of incoming-child.php
     * @return array{mixed, array{ok: bool, error: ?string}|null, int} the first result, the child's answer, how many were waiting
     */
    public static function interleave(callable $first, array $child, ?callable $then = null): array
    {
        config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);

        DB::beginTransaction();
        $a = $first();
        $process = new Process([PHP_BINARY, __DIR__.'/incoming-child.php', ...array_map(strval(...), $child)], base_path(), ['APP_ENV' => 'testing']);
        $process->setTimeout(60);
        $process->start();

        $deadline = microtime(true) + 20;
        $waiting = 0;
        while ($waiting === 0 && microtime(true) < $deadline) {
            $waiting = (int) DB::connection('pgsql_observer')->selectOne(
                "select count(*) as n from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'"
            )->n;
            usleep(50_000);
        }
        if ($then !== null) {
            $then();
        }
        DB::commit();
        $process->wait();

        return [$a, json_decode($process->getOutput(), true), $waiting];
    }
}
