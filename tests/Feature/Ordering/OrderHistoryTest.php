<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\History;
use Tests\Support\Incoming;
use Tests\Support\Orders;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

/* Story 8 acceptance criteria over HTTP and the database. */
beforeEach(function () {
    $this->travelTo('2026-12-28 10:00:00');
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    $this->otherStore = Cart::storeRow(Accounts::member('owner@alamal.test', 'store'));
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->session = Orders::session($this->storeUser);
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    $this->rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00');
    $this->oil = Cart::product($this->supplier, $this->category, 'Oil', '5.50');
    $this->open = fn (int|string $order) => Reviews::get($this->session, History::BASE."/{$order}");
});

test('ac_8_1', function () {
    [, $second] = Browse::supplier('مؤسسة البركة');
    $soap = Cart::product($second, $this->category, 'Soap', '7.00');
    $first = History::order($this->supplier, $this->store, [$this->rice => 4]);
    History::order($this->supplier, $this->otherStore, [$this->rice => 1]);
    $newest = History::order($second, $this->store, [$soap => 1], 'confirmed');
    History::order($second, $this->otherStore, [$soap => 2]);
    $old = History::order($this->supplier, $this->store, [$this->oil => 2], 'completed', at: now()->subDay());

    Reviews::get($this->session, History::BASE)->assertOk()->assertExactJson([
        'items' => [
            ['id' => $newest, 'reference' => History::reference(3), 'business_name' => 'مؤسسة البركة', 'status' => 'confirmed', 'total' => '7.00'],
            ['id' => $first, 'reference' => History::reference(1), 'business_name' => 'شركة المجد للتوزيع', 'status' => 'pending', 'total' => '40.00'],
            ['id' => $old, 'reference' => History::reference(5), 'business_name' => 'شركة المجد للتوزيع', 'status' => 'completed', 'total' => '11.00'],
        ],
        'total' => 3,
    ]);
});

test('ac_8_2', function () {
    // Before the first request with a session: a later login would carry its cookie and end it.
    $supplier = Orders::session($this->supplierUser);
    Cart::add($this->session, $this->rice, 4)->assertSuccessful();
    Orders::submit($this->session, 'history-key-1')->assertCreated();
    $order = (int) DB::table('orders')->value('id');
    $this->travelTo('2026-12-28 10:30:00');
    Incoming::act($supplier, $order, 'confirmation')->assertOk();
    $this->travelTo('2026-12-28 11:05:00');
    Incoming::act($supplier, $order, 'readiness')->assertOk();

    $body = ($this->open)($order)->assertOk()->json();

    $entry = fn (string $status, string $at, string $role, string $name) => [
        'status' => $status, 'changed_at' => $at, 'actor_role' => $role, 'actor_business_name' => $name,
        'reason_code' => null, 'reason_text' => null,
    ];
    expect($body['status'])->toBe('ready')
        ->and($body['timeline'])->toBe([
            $entry('pending', '2026-12-28T10:00:00+00:00', 'store', 'Business of owner@alnoor.test'),
            $entry('confirmed', '2026-12-28T10:30:00+00:00', 'supplier', 'شركة المجد للتوزيع'),
            $entry('ready', '2026-12-28T11:05:00+00:00', 'supplier', 'شركة المجد للتوزيع'),
        ]);
});

test('ac_8_3', function () {
    $own = History::order($this->supplier, $this->store, [$this->rice => 1]);
    $foreign = History::order($this->supplier, $this->otherStore, [$this->rice => 1]);

    $bodies = array_map(fn (int|string $id) => ($this->open)($id)->assertStatus(404)->json(),
        [$foreign, 999999, 'abc', "{$own}abc", '-1', '99999999999999999999']);

    expect($bodies[0]['code'])->toBe('NotFound')
        ->and(array_unique(array_map(json_encode(...), $bodies)))->toHaveCount(1);
});

test('ac_8_4', function () {
    $order = History::order($this->supplier, $this->store, [$this->oil => 2, $this->rice => 4]);
    DB::table('products')->where('id', $this->rice)->update(['price' => '99.00', 'is_active' => false]);

    $body = ($this->open)($order)->assertOk()->json();

    expect($body['lines'])->toBe([
        ['product_name' => 'Oil', 'unit' => 'carton', 'quantity' => 2, 'unit_price' => '5.50', 'subtotal' => '11.00'],
        ['product_name' => 'Rice', 'unit' => 'carton', 'quantity' => 4, 'unit_price' => '10.00', 'subtotal' => '40.00'],
    ])->and($body['total'])->toBe('51.00');
});
