<?php

use App\Domain\Identity\DeactivateAccount;
use App\Domain\Ordering\ChangeOrderStatus;
use App\Domain\Ordering\ExpirePendingOrders;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\SubmitCart;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Deactivation;
use Tests\Support\Incoming;

/*
 * Story 11 races on two database connections (threat model 11, "Tampering"): a deactivation against the supplier's own
 * step, the expiry job, a submission and a second administrator. In all of them the stock returns once and no open
 * order of a suspended account is left behind.
 */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, categories, audit_log, notifications, order_reference_counters RESTART IDENTITY CASCADE'));

beforeEach(function () {
    $this->admin = Accounts::admin();
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    $this->rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00', 6);
    $this->deactivate = fn (int $user) => app(DeactivateAccount::class)($user, $this->admin);
    $this->child = fn (int $user) => ['account-child.php', 'deactivate', $user, $this->admin];
    $this->inCart = fn () => DB::table('cart_items')->insert([
        'store_id' => $this->store, 'product_id' => $this->rice, 'quantity' => 2, 'price_seen' => '10.00',
    ]);
    $this->reasons = fn (int $order) => DB::table('order_status_changes')->where('order_id', $order)->where('to_status', 'cancelled')->pluck('reason_code')->all();
});

test('sec_11_deactivation_vs_confirm_returns_stock_once', function (string $account) {
    $user = $account === 'supplier' ? $this->supplierUser : $this->storeUser;
    $order = Incoming::order($this->supplier, $this->store, [$this->rice => 4]);

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => app(ChangeOrderStatus::class)($this->supplierUser, $order, OrderStatus::Confirmed),
        ($this->child)($user),
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b)->toBe(['ok' => true, 'error' => null])
        ->and(Incoming::status($order))->toBe('cancelled')
        ->and(Incoming::lastChange($order)['from_status'])->toBe('confirmed')
        ->and(($this->reasons)($order))->toBe(["{$account}_deactivated"])
        ->and(Incoming::stock($this->rice))->toBe(6);
})->with(['supplier', 'store']);

test('sec_11_confirm_after_deactivation_takes_no_stock', function () {
    $order = Incoming::order($this->supplier, $this->store, [$this->rice => 4]);

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => ($this->deactivate)($this->supplierUser),
        ['incoming-child.php', $this->supplierUser, $order, 'confirmed'],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['error'])->toBe('InvalidTransition')
        ->and(Incoming::status($order))->toBe('cancelled')
        ->and(Incoming::stock($this->rice))->toBe(6);
});

test('sec_11_deactivation_vs_mark_ready_returns_stock_once', function () {
    $order = Incoming::order($this->supplier, $this->store, [$this->rice => 4], 'confirmed');

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => app(ChangeOrderStatus::class)($this->supplierUser, $order, OrderStatus::Ready),
        ($this->child)($this->supplierUser),
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and([$a->ok, $b['ok']])->toBe([true, true])
        ->and(Incoming::lastChange($order))->toMatchArray(['from_status' => 'ready', 'to_status' => 'cancelled'])
        ->and(Incoming::stock($this->rice))->toBe(10);
});

test('sec_11_deactivation_vs_completion_leaves_the_order_completed', function () {
    $order = Incoming::order($this->supplier, $this->store, [$this->rice => 4], 'ready');

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => app(ChangeOrderStatus::class)($this->supplierUser, $order, OrderStatus::Completed),
        ($this->child)($this->supplierUser),
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and([$a->ok, $b['ok']])->toBe([true, true])
        ->and(Incoming::status($order))->toBe('completed')
        ->and(Incoming::stock($this->rice))->toBe(6);
});

test('sec_11_deactivation_vs_expiry_cancels_once', function () {
    $order = Incoming::order($this->supplier, $this->store, [$this->rice => 4], at: now()->subHours(73));

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => app(ExpirePendingOrders::class)(),
        ($this->child)($this->supplierUser),
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a)->toBe(1)
        ->and($b['ok'])->toBeTrue()
        ->and(($this->reasons)($order))->toBe(['expired'])
        ->and(Incoming::stock($this->rice))->toBe(6)
        ->and(DB::table('notifications')->where('type', 'order.cancelled_account_deactivated')->count())->toBe(0);
});

test('sec_11_two_admins_one_wins', function () {
    $order = Incoming::order($this->supplier, $this->store, [$this->rice => 4], 'confirmed');

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => ($this->deactivate)($this->supplierUser),
        ($this->child)($this->supplierUser),
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b)->toBe(['ok' => false, 'error' => 'AlreadySuspended'])
        ->and(($this->reasons)($order))->toBe(['supplier_deactivated'])
        ->and(Incoming::stock($this->rice))->toBe(10)
        ->and(DB::table('audit_log')->where('action', 'account.deactivated')->count())->toBe(1)
        ->and(DB::table('notifications')->count())->toBe(1);
});

test('sec_11_a_submission_during_the_deactivation_leaves_no_open_order', function (string $account, string $error) {
    ($this->inCart)();

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => ($this->deactivate)($account === 'supplier' ? $this->supplierUser : $this->storeUser),
        ['order-child.php', 'submit', $this->storeUser, 'race-key-0001', ''],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['error'])->toBe($error)
        ->and(DB::table('orders')->count())->toBe(0);
})->with([
    'the store is deactivated' => ['store', 'CartEmpty'],
    'the supplier is deactivated' => ['supplier', 'CartChanged'],
]);

test('sec_11_a_deactivation_during_the_submission_cancels_its_order', function (string $account) {
    ($this->inCart)();

    [$a, $b, $waiting] = Deactivation::interleave(
        fn () => app(SubmitCart::class)($this->storeUser, 'race-key-0002', ''),
        ($this->child)($account === 'supplier' ? $this->supplierUser : $this->storeUser),
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b)->toBe(['ok' => true, 'error' => null])
        ->and(DB::table('orders')->pluck('status')->all())->toBe(['cancelled'])
        ->and(Incoming::stock($this->rice))->toBe(6);
})->with(['store', 'supplier']);

test('sec_11_stock_returns_in_product_order', function () {
    $soap = Cart::product($this->supplier, $this->category, 'Soap', '7.00', 6);
    Incoming::order($this->supplier, $this->store, [$soap => 1, $this->rice => 1], 'confirmed');
    Incoming::order($this->supplier, $this->store, [$soap => 2, $this->rice => 3], 'ready');
    $lock = fn (int $product) => DB::table('products')->where('id', $product)->update(['updated_at' => now()]);

    // The child must wait for the first product before it touches the second; if it held the second one, this update
    // would time out.
    [, $b, $waiting] = Deactivation::interleave(
        fn () => $lock($this->rice),
        ($this->child)($this->supplierUser),
        function () use ($lock, $soap) {
            DB::statement("SET LOCAL lock_timeout = '500ms'");
            $lock($soap);
        },
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($b)->toBe(['ok' => true, 'error' => null])
        ->and([Incoming::stock($this->rice), Incoming::stock($soap)])->toBe([10, 9]);
});
