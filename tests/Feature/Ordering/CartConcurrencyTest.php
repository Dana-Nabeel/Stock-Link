<?php

use App\Domain\Ordering\AddToCart;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;

/*
 * Two adds of the same product to one cart at once (forced interleaving of spec 4.0): add A runs and is held open;
 * add B (a child process on another connection) must wait; A commits; B finishes. Neither fails on the unique key,
 * no quantity is lost, and the stock check sees A's quantity.
 */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, categories, audit_log RESTART IDENTITY CASCADE'));

/** Runs add A in an open transaction, starts add B, waits until B blocks on a lock, then commits A. */
function interleavedAdds(int $store, int $product, int $first, int $second): array
{
    config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);

    DB::beginTransaction();
    $a = app(AddToCart::class)($store, $product, $first);
    $b = new Process([PHP_BINARY, 'tests/Support/cart-child.php', (string) $store, (string) $product, (string) $second], base_path(), ['APP_ENV' => 'testing']);
    $b->setTimeout(60);
    $b->start();

    $deadline = microtime(true) + 20;
    $waiting = 0;
    while ($waiting === 0 && microtime(true) < $deadline) {
        $waiting = (int) DB::connection('pgsql_observer')->selectOne(
            "select count(*) as n from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'"
        )->n;
        usleep(50_000);
    }
    DB::commit();
    $b->wait();

    return [$a, json_decode($b->getOutput(), true), $waiting];
}

beforeEach(function () {
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    [, $supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->supplier = $supplier;
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
});

test('sec_5_concurrent_adds_sum_quantities', function () {
    $product = Cart::product($this->supplier, $this->category, 'Rice', stock: 10);

    [$a, $b, $waiting] = interleavedAdds($this->storeUser, $product, 2, 3);

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b)->toBe(['ok' => true, 'error' => null, 'details' => []])
        ->and(Cart::lines($this->storeUser))->toBe([$product => 5]);
});

test('sec_5_concurrent_adds_respect_stock', function () {
    $product = Cart::product($this->supplier, $this->category, 'Rice', stock: 3);

    [$a, $b, $waiting] = interleavedAdds($this->storeUser, $product, 2, 2);

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b)->toBe(['ok' => false, 'error' => 'InsufficientStock', 'details' => ['stock' => 3, 'in_cart' => 2]])
        ->and(Cart::lines($this->storeUser))->toBe([$product => 2]);
});
