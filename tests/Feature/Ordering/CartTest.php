<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Products;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

/* Story 5 acceptance criteria over HTTP and the database (spec 4, Story 5). */
beforeEach(function () {
    [$this->storeUser, $this->store] = Cart::store('owner@alnoor.test');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    [$this->supplierAUser, $this->supplierA] = Browse::supplier('شركة المجد للتوزيع');
    [, $this->supplierB] = Browse::supplier('شركة النور للتجارة');
});

test('ac_5_1', function () {
    $a1 = Cart::product($this->supplierA, $this->category, 'A1', '10.00');
    $a2 = Cart::product($this->supplierA, $this->category, 'A2', '5.50');
    $b1 = Cart::product($this->supplierB, $this->category, 'B1', '7.00');

    Cart::add($this->store, $a1, 2)->assertOk()->assertJsonPath('code', 'CartLineAdded');
    Cart::add($this->store, $a2, 1)->assertOk();
    Cart::add($this->store, $b1, 3)->assertOk();

    $cart = Reviews::get($this->store, Cart::BASE)->assertOk()->json();
    expect(array_column(array_column($cart['groups'], 'supplier'), 'id'))->toBe([$this->supplierA, $this->supplierB])
        ->and(array_column($cart['groups'], 'subtotal'))->toBe(['25.50', '21.00'])
        ->and(array_column($cart['groups'][0]['lines'], 'subtotal'))->toBe(['20.00', '5.50'])
        ->and($cart['total'])->toBe('46.50')
        ->and($cart['line_count'])->toBe(3);
});

test('ac_5_2', function () {
    $product = Cart::product($this->supplierA, $this->category, 'Rice');
    Cart::add($this->store, $product, 3)->assertOk();

    Cart::add($this->store, $product, 2)->assertOk()->assertJsonPath('code', 'CartLineAdded');

    $lines = Reviews::get($this->store, Cart::BASE)->json('groups.0.lines');
    expect(Cart::lines($this->storeUser))->toBe([$product => 5])
        ->and($lines)->toHaveCount(1)
        ->and($lines[0]['quantity'])->toBe(5);
});

test('ac_5_3', function (mixed $quantity) {
    $product = Cart::product($this->supplierA, $this->category, 'Rice');
    Cart::add($this->store, $product, 1)->assertOk();
    $before = Cart::snapshot();

    Cart::add($this->store, $product, $quantity)
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonStructure(['details' => ['errors' => ['quantity']]]);

    expect(Cart::snapshot())->toBe($before);
})->with(['zero' => [0], 'negative' => [-1], 'fraction' => [1.5]]);

test('ac_5_4', function (string $case) {
    $product = match ($case) {
        'inactive product' => Cart::product($this->supplierA, $this->category, 'Rice', active: false),
        'pending supplier' => Cart::product(Browse::supplier('مورد قيد المراجعة', 'pending')[1], $this->category, 'Rice'),
        'suspended supplier' => Cart::product(Browse::supplier('مورد موقوف', 'approved', 'suspended')[1], $this->category, 'Rice'),
    };

    Cart::add($this->store, $product, 1)->assertStatus(409)->assertJsonPath('code', 'ProductUnavailable');

    expect(Cart::snapshot())->toBe([]);
})->with(['inactive product', 'pending supplier', 'suspended supplier']);

test('ac_5_5', function () {
    $product = Cart::product($this->supplierA, $this->category, 'Rice', stock: 10);
    Cart::add($this->store, $product, 8)->assertOk();

    Cart::add($this->store, $product, 3)
        ->assertStatus(409)
        ->assertJsonPath('code', 'InsufficientStock')
        ->assertJsonPath('details.stock', 10)
        ->assertJsonPath('details.in_cart', 8);

    expect(Cart::lines($this->storeUser))->toBe([$product => 8]);
});

test('ac_5_6', function () {
    $product = Cart::product($this->supplierA, $this->category, 'Rice', stock: 10);
    Cart::add($this->store, $product, 5)->assertOk();
    $line = Cart::lineId($this->storeUser, $product);

    Cart::change($this->store, $line, 2)->assertOk()->assertJsonPath('code', 'CartLineChanged');
    expect(Cart::lines($this->storeUser))->toBe([$product => 2]);

    Cart::change($this->store, $line, 11)->assertStatus(409)->assertJsonPath('code', 'InsufficientStock');
    expect(Cart::lines($this->storeUser))->toBe([$product => 2]);
});

test('ac_5_7', function () {
    $kept = Cart::product($this->supplierA, $this->category, 'Oil', '5.50');
    $removed = Cart::product($this->supplierB, $this->category, 'Sugar', '7.00');
    Cart::add($this->store, $kept, 2)->assertOk();
    Cart::add($this->store, $removed, 3)->assertOk();

    Cart::remove($this->store, Cart::lineId($this->storeUser, $removed))->assertOk()->assertJsonPath('code', 'CartLineRemoved');

    $cart = Reviews::get($this->store, Cart::BASE)->json();
    expect(Cart::lines($this->storeUser))->toBe([$kept => 2])
        ->and($cart['line_count'])->toBe(1)
        ->and($cart['groups'])->toHaveCount(1)
        ->and($cart['groups'][0]['subtotal'])->toBe('11.00')
        ->and($cart['total'])->toBe('11.00');
});

/*
 * The cart part of AC 3.5 ran on a test-only route before Story 5 (progress.md). This runs it on the real cart: after
 * the supplier deactivates a product through its own route, adding it answers ProductUnavailable.
 */
test('ac_3_5_on_the_cart', function () {
    $kept = Browse::product($this->supplierA, $this->category, 'Oil');
    $deactivated = Browse::product($this->supplierA, $this->category, 'Rice');
    Accounts::forgetRequest();
    $email = DB::table('users')->where('id', $this->supplierAUser)->value('email');
    $supplierSession = (string) Accounts::sessionId(Accounts::login($email));

    Reviews::post($supplierSession, Products::BASE."/{$deactivated}/deactivation")->assertOk();

    Cart::add($this->store, $deactivated, 1)->assertStatus(409)->assertJsonPath('code', 'ProductUnavailable');
    Cart::add($this->store, $kept, 1)->assertOk();
    expect(Cart::lines($this->storeUser))->toBe([$kept => 1]);
});
