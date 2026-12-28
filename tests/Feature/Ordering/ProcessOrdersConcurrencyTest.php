<?php

use App\Domain\Ordering\ChangeOrderStatus;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Incoming;

/* Story 7 races on two database connections (spec 4.0 "Concurrency"): stock, two decisions, and lock order. */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, categories, audit_log, notifications, order_reference_counters RESTART IDENTITY CASCADE'));

beforeEach(function () {
    $this->store = Cart::storeRow(Accounts::member('owner@alnoor.test', 'store'));
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    $this->rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00', 6);
    $this->order = fn () => Incoming::order($this->supplier, $this->store, [$this->rice => 4]);
    $this->move = fn (int $order, OrderStatus $to, ?string $reason = null) => app(ChangeOrderStatus::class)($this->supplierUser, $order, $to, $reason);
});

test('ac_7_11', function () {
    [$first, $second] = [($this->order)(), ($this->order)()];

    [$a, $b, $waiting] = Incoming::interleave(
        fn () => ($this->move)($first, OrderStatus::Confirmed),
        [$this->supplierUser, $second, 'confirmed'],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['error'])->toBe('InsufficientStock')
        ->and(Incoming::status($first))->toBe('confirmed')
        ->and(Incoming::status($second))->toBe('pending')
        ->and(Incoming::stock($this->rice))->toBe(2)
        ->and(DB::table('notifications')->count())->toBe(1);
});

test('ac_7_12', function (OrderStatus $winner, OrderStatus $loser, int $stock) {
    $order = ($this->order)();

    [$a, $b, $waiting] = Incoming::interleave(
        fn () => ($this->move)($order, $winner, 'x'),
        [$this->supplierUser, $order, $loser->value, 'x'],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['error'])->toBe('InvalidTransition')
        ->and(Incoming::status($order))->toBe($winner->value)
        ->and(Incoming::stock($this->rice))->toBe($stock)
        ->and(DB::table('order_status_changes')->where('order_id', $order)->count())->toBe(2)
        ->and(DB::table('notifications')->count())->toBe(1);
})->with([
    'confirm first' => [OrderStatus::Confirmed, OrderStatus::Rejected, 2],
    'reject first' => [OrderStatus::Rejected, OrderStatus::Confirmed, 6],
]);

test('sec_7_opposite_order_confirms_do_not_deadlock', function () {
    $soap = Cart::product($this->supplier, $this->category, 'Soap', '7.00', 6);
    $order = Incoming::order($this->supplier, $this->store, [$soap => 1, $this->rice => 1]);
    $lock = fn (int $product) => DB::table('products')->where('id', $product)->update(['updated_at' => now()]);

    // The child must wait for the first product before it touches the second, although its lines are stored the other
    // way round; if it held the second one, this update would time out.
    [, $b, $waiting] = Incoming::interleave(
        fn () => $lock($this->rice),
        [$this->supplierUser, $order, 'confirmed'],
        function () use ($lock, $soap) {
            DB::statement("SET LOCAL lock_timeout = '500ms'");
            $lock($soap);
        },
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($b)->toBe(['ok' => true, 'error' => null])
        ->and([Incoming::stock($this->rice), Incoming::stock($soap)])->toBe([5, 5]);
});

test('sec_7_a_deadlock_is_retried_once', function (string $state, int $failures, int $attempts, bool $succeeds) {
    $tries = 0;
    $work = function () use (&$tries, $state, $failures): Result {
        $tries++;
        DB::table('products')->where('id', $this->rice)->decrement('stock_quantity');
        if ($tries <= $failures) {
            $error = new PDOException('stopped');
            $error->errorInfo = [$state, 7, 'stopped'];
            throw new QueryException('pgsql', 'select 1', [], $error);
        }

        return Result::ok('done');
    };

    if ($succeeds) {
        expect(app(UnitOfWork::class)->run($work)->value)->toBe('done');
    } else {
        expect(fn () => app(UnitOfWork::class)->run($work))->toThrow(QueryException::class);
    }

    expect($tries)->toBe($attempts)
        ->and(DB::transactionLevel())->toBe(0)
        ->and(Incoming::stock($this->rice))->toBe($succeeds ? 5 : 6);
})->with([
    'one deadlock' => ['40P01', 1, 2, true],
    'two deadlocks' => ['40P01', 2, 2, false],
    'another failure' => ['23505', 1, 1, false],
]);

test('sec_7_a_deadlock_inside_an_outer_transaction_is_not_retried', function () {
    $tries = 0;
    DB::beginTransaction();

    $work = function () use (&$tries): Result {
        $tries++;
        $error = new PDOException('stopped');
        $error->errorInfo = ['40P01', 7, 'stopped'];
        throw new QueryException('pgsql', 'select 1', [], $error);
    };
    expect(fn () => app(UnitOfWork::class)->run($work))->toThrow(QueryException::class);
    DB::rollBack();

    expect($tries)->toBe(1);
});
