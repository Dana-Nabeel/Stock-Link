<?php

use App\Domain\Catalog\UpdateProduct;
use App\Domain\Ordering\SubmitCart;
use App\Domain\Ordering\SubmitError;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Orders;

/* Story 6 races on two database connections (spec 4.0 "Concurrency"): the same key, two keys, and a price change. */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, categories, audit_log, notifications, order_reference_counters RESTART IDENTITY CASCADE'));

beforeEach(function () {
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    [$this->supplierUser, $supplierA] = Browse::supplier('شركة المجد للتوزيع');
    [, $supplierB] = Browse::supplier('شركة النور للتجارة');
    $category = Catalog::category('مواد غذائية', 'Groceries');
    $this->rice = Cart::product($supplierA, $category, 'Rice', '10.00');
    foreach ([$this->rice, Cart::product($supplierB, $category, 'Soap', '7.00')] as $product) {
        DB::table('cart_items')->insert([
            'store_id' => Cart::storeRow($this->storeUser), 'product_id' => $product, 'quantity' => 2,
            'price_seen' => DB::table('products')->where('id', $product)->value('price'),
        ]);
    }
});

test('ac_6_7', function () {
    [$a, $b, $waiting] = Orders::interleave(
        fn () => app(SubmitCart::class)($this->storeUser, 'same-key-0001', 'N'),
        ['submit', $this->storeUser, 'same-key-0001', 'N'],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['ok'])->toBeTrue()
        ->and($b['replayed'])->toBeTrue()
        ->and($b['references'])->toHaveCount(2)
        ->and($b['references'])->toBe(array_column($a->value->orders, 'reference'))
        ->and(DB::table('order_submissions')->count())->toBe(1)
        ->and(DB::table('orders')->count())->toBe(2)
        ->and(DB::table('notifications')->count())->toBe(2);
});

test('sec_6_two_keys_at_once_create_one_set', function () {
    [$a, $b, $waiting] = Orders::interleave(
        fn () => app(SubmitCart::class)($this->storeUser, 'first-key-0001', ''),
        ['submit', $this->storeUser, 'second-key-0001', ''],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['error'])->toBe('CartEmpty')
        ->and(DB::table('orders')->count())->toBe(2);
});

test('sec_6_price_change_during_submit_waits_for_lock', function () {
    [$a, $b, $waiting] = Orders::interleave(
        fn () => app(SubmitCart::class)($this->storeUser, 'price-key-0001', ''),
        ['price', $this->supplierUser, $this->rice, '12.00'],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['ok'])->toBeTrue()
        ->and((string) DB::table('products')->where('id', $this->rice)->value('price'))->toBe('12.00')
        ->and((string) DB::table('order_items')->where('product_id', $this->rice)->value('unit_price'))->toBe('10.00');
});

test('sec_6_submit_during_price_change_sees_the_new_price', function () {
    [$a, $b, $waiting] = Orders::interleave(
        fn () => app(UpdateProduct::class)($this->supplierUser, $this->rice, ['price' => '12.00']),
        ['submit', $this->storeUser, 'price-key-0002', ''],
    );

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and($b['error'])->toBe(SubmitError::CartChanged->value)
        ->and(DB::table('orders')->count())->toBe(0)
        ->and((string) DB::table('cart_items')->where('product_id', $this->rice)->value('price_seen'))->toBe('12.00');
});
