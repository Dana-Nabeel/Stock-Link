<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Orders;
use Tests\Support\Products;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

/* Story 6 acceptance criteria over HTTP and the database (spec 4, Story 6). AC 6.7 is in SubmitConcurrencyTest. */
const CHECKOUT_KEY = 'checkout-0001';

beforeEach(function () {
    $this->travelTo('2026-12-27 10:00:00');
    [$this->storeUser, $this->store] = Cart::store('owner@alnoor.test');
    $category = Catalog::category('مواد غذائية', 'Groceries');
    [$this->supplierAUser, $this->supplierA] = Browse::supplier('شركة المجد للتوزيع');
    [$this->supplierBUser, $this->supplierB] = Browse::supplier('شركة النور للتجارة');
    $this->a1 = Cart::product($this->supplierA, $category, 'A1', '10.00');
    $this->a2 = Cart::product($this->supplierA, $category, 'A2', '5.50');
    $this->b1 = Cart::product($this->supplierB, $category, 'B1', '7.00');
    $this->fill = function (): void {
        Cart::add($this->store, $this->a1, 2)->assertOk();
        Cart::add($this->store, $this->a2, 1)->assertOk();
        Cart::add($this->store, $this->b1, 3)->assertOk();
    };
});

test('ac_6_1', function () {
    ($this->fill)();

    $response = Orders::submit($this->store, CHECKOUT_KEY, 'after 10 am')->assertStatus(201)->assertJsonPath('code', 'OrdersSubmitted');

    $orders = DB::table('orders')->orderBy('supplier_id')->get();
    $items = fn (int $order) => DB::table('order_items')->where('order_id', $order)->orderBy('product_id')
        ->get(['product_id', 'supplier_id', 'quantity', 'unit_price', 'subtotal'])->map(fn ($row) => array_values((array) $row))->all();
    expect($orders)->toHaveCount(2)
        ->and($orders->pluck('supplier_id')->all())->toBe([$this->supplierA, $this->supplierB])
        ->and($orders->pluck('store_id')->unique()->all())->toBe([Cart::storeRow($this->storeUser)])
        ->and($orders->pluck('status')->all())->toBe(['pending', 'pending'])
        ->and($orders->pluck('notes')->all())->toBe(['after 10 am', 'after 10 am'])
        ->and($orders->pluck('total_amount')->all())->toBe(['25.50', '21.00'])
        ->and($orders->pluck('reference_number')->all())->toBe(['SL-20261227-000001', 'SL-20261227-000002'])
        ->and($items($orders[0]->id))->toBe([
            [$this->a1, $this->supplierA, 2, '10.00', '20.00'],
            [$this->a2, $this->supplierA, 1, '5.50', '5.50'],
        ])
        ->and($items($orders[1]->id))->toBe([[$this->b1, $this->supplierB, 3, '7.00', '21.00']])
        ->and($response->json('details.orders'))->toBe([
            ['reference' => 'SL-20261227-000001', 'business_name' => 'شركة المجد للتوزيع', 'total' => '25.50'],
            ['reference' => 'SL-20261227-000002', 'business_name' => 'شركة النور للتجارة', 'total' => '21.00'],
        ]);
});

test('ac_6_1_the_sequence_starts_again_each_day', function () {
    ($this->fill)();
    Orders::submit($this->store, CHECKOUT_KEY)->assertStatus(201);
    Cart::add($this->store, $this->a1, 1)->assertOk();
    expect(Orders::references(Orders::submit($this->store, CHECKOUT_KEY.'-2')))->toBe(['SL-20261227-000003']);

    $this->travelTo('2026-12-27 22:00:00');
    $session = Orders::session($this->storeUser);
    Cart::add($session, $this->a1, 1)->assertOk();

    expect(Orders::references(Orders::submit($session, CHECKOUT_KEY.'-3')))->toBe(['SL-20261228-000001']);
});

test('ac_6_2', function () {
    ($this->fill)();
    Orders::submit($this->store, CHECKOUT_KEY)->assertStatus(201);

    Products::patch(Orders::session($this->supplierAUser), Products::BASE."/{$this->a1}", ['price' => '12.00'])->assertOk();

    expect((string) DB::table('products')->where('id', $this->a1)->value('price'))->toBe('12.00')
        ->and((string) DB::table('order_items')->where('product_id', $this->a1)->value('unit_price'))->toBe('10.00')
        ->and((string) DB::table('orders')->where('supplier_id', $this->supplierA)->value('total_amount'))->toBe('25.50');
});

test('ac_6_3', function () {
    Event::fake([BroadcastNotificationCreated::class]);
    ($this->fill)();

    Orders::submit($this->store, CHECKOUT_KEY)->assertStatus(201);

    $cart = Reviews::get($this->store, Cart::BASE)->json();
    $told = DB::table('notifications')->where('type', 'order.submitted')->orderBy('notifiable_id')->get();
    $order = fn (int $supplier) => DB::table('orders')->where('supplier_id', $supplier)->first();
    expect($cart['line_count'])->toBe(0)
        ->and(DB::table('cart_items')->count())->toBe(0)
        ->and(DB::table('notifications')->count())->toBe(2)
        ->and($told->pluck('notifiable_id')->all())->toBe([$this->supplierAUser, $this->supplierBUser])
        ->and(json_decode($told[0]->data, true))->toEqual(['reference' => $order($this->supplierA)->reference_number, 'order_id' => $order($this->supplierA)->id])
        ->and(json_decode($told[1]->data, true))->toEqual(['reference' => $order($this->supplierB)->reference_number, 'order_id' => $order($this->supplierB)->id]);
    Event::assertDispatchedTimes(BroadcastNotificationCreated::class, 2);
});

test('ac_6_4', function () {
    Orders::submit($this->store, CHECKOUT_KEY)->assertStatus(409)->assertJsonPath('code', 'CartEmpty');

    expect(Orders::counts())->toBe(Orders::NOTHING);
});

test('ac_6_5', function () {
    ($this->fill)();
    $first = Orders::submit($this->store, CHECKOUT_KEY, 'N')->assertStatus(201);
    $before = Orders::counts();

    $again = Orders::submit($this->store, CHECKOUT_KEY, 'N')->assertStatus(200);

    expect(Orders::references($first))->toHaveCount(2)
        ->and($again->json('details'))->toBe($first->json('details'))
        ->and(Orders::counts())->toBe($before);
});

test('ac_6_6', function () {
    ($this->fill)();
    Orders::submit($this->store, CHECKOUT_KEY, 'N')->assertStatus(201);
    Cart::add($this->store, $this->a1, 1)->assertOk();
    $before = [Orders::counts(), Cart::snapshot()];

    Orders::submit($this->store, CHECKOUT_KEY, 'another note')->assertStatus(409)->assertJsonPath('code', 'IdempotencyKeyReused');

    expect([Orders::counts(), Cart::snapshot()])->toBe($before);
});

test('ac_6_8', function (?string $key) {
    ($this->fill)();
    $before = Cart::snapshot();

    Orders::submit($this->store, $key)->assertStatus(400)->assertJsonPath('code', 'IdempotencyKeyRequired');

    expect(Orders::counts())->toBe(Orders::NOTHING)
        ->and(Cart::snapshot())->toBe($before);
})->with(['no header' => [null], 'an empty header' => ['']]);

test('ac_6_9', function (string $secondKey) {
    ($this->fill)();
    DB::table('products')->where('id', $this->a1)->update(['price' => '12.00']);
    $line = Cart::lineId($this->storeUser, $this->a1);

    Orders::submit($this->store, CHECKOUT_KEY)
        ->assertStatus(409)
        ->assertJsonPath('code', 'CartChanged')
        ->assertJsonPath('details.changes', [[
            'line_id' => $line, 'product_id' => $this->a1, 'name' => 'A1', 'change' => 'price_changed',
            'old_price' => '10.00', 'new_price' => '12.00',
        ]]);
    expect(Orders::counts())->toBe(Orders::NOTHING)
        ->and(Reviews::get($this->store, Cart::BASE)->json('groups.0.lines.0.price'))->toBe('12.00')
        ->and(Cart::lines($this->storeUser))->toBe([$this->a1 => 2, $this->a2 => 1, $this->b1 => 3]);

    Orders::submit($this->store, $secondKey)->assertStatus(201);
    expect((string) DB::table('order_items')->where('product_id', $this->a1)->value('unit_price'))->toBe('12.00');
})->with(['the same key' => ['checkout-0001'], 'a new key' => ['checkout-0002']]);

test('ac_6_10', function (string $case) {
    ($this->fill)();
    $line = Cart::lineId($this->storeUser, $this->b1);
    $case === 'deactivated product'
        ? DB::table('products')->where('id', $this->b1)->update(['is_active' => false])
        : DB::table('users')->where('id', $this->supplierBUser)->update(['status' => 'suspended']);

    Orders::submit($this->store, CHECKOUT_KEY)
        ->assertStatus(409)
        ->assertJsonPath('code', 'CartChanged')
        ->assertJsonPath('details.changes', [['line_id' => $line, 'product_id' => $this->b1, 'name' => 'B1', 'change' => 'unavailable']]);

    expect(Orders::counts())->toBe(Orders::NOTHING)
        ->and(Cart::lines($this->storeUser))->toBe([$this->a1 => 2, $this->a2 => 1]);
})->with(['deactivated product', 'suspended supplier']);

test('ac_6_11', function () {
    Cart::add($this->store, $this->a1, 5)->assertOk();
    DB::table('products')->where('id', $this->a1)->update(['stock_quantity' => 3]);
    $line = Cart::lineId($this->storeUser, $this->a1);

    Orders::submit($this->store, CHECKOUT_KEY)
        ->assertStatus(409)
        ->assertJsonPath('code', 'CartChanged')
        ->assertJsonPath('details.changes', [[
            'line_id' => $line, 'product_id' => $this->a1, 'name' => 'A1', 'change' => 'insufficient_stock', 'stock' => 3, 'quantity' => 5,
        ]]);
    expect(Orders::counts())->toBe(Orders::NOTHING)
        ->and(Cart::lines($this->storeUser))->toBe([$this->a1 => 5]);

    Cart::change($this->store, $line, 3)->assertOk();
    Orders::submit($this->store, CHECKOUT_KEY)->assertStatus(201);
    expect((int) DB::table('products')->where('id', $this->a1)->value('stock_quantity'))->toBe(3);
});
