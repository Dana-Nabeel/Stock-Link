<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Incoming;
use Tests\Support\Orders;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

/* Story 7 acceptance criteria over HTTP and the database. AC 7.11 and 7.12 are in ProcessOrdersConcurrencyTest. */
beforeEach(function () {
    $this->travelTo('2026-12-27 10:00:00');
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->session = Orders::session($this->supplierUser);
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    $this->rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00', 10);
    $this->order = fn (string $status = 'pending', ?DateTimeInterface $at = null) => Incoming::order(
        $this->supplier, $this->store, [$this->rice => 4], $status, at: $at);
    $this->change = fn (string $from, string $to, ?string $code = null, ?string $text = null) => [
        'from_status' => $from, 'to_status' => $to, 'changed_by' => $code === 'expired' ? null : $this->supplierUser,
        'reason_code' => $code, 'reason_text' => $text, 'changed_at' => '2026-12-27 10:00:00',
    ];
});

test('ac_7_1', function () {
    [, $other] = Browse::supplier('شركة النور للتجارة');
    $soap = Cart::product($other, $this->category, 'Soap', '7.00');
    $first = ($this->order)();
    Incoming::order($other, $this->store, [$soap => 1]);
    $second = ($this->order)();
    $old = ($this->order)('ready', now()->subHour());

    $name = 'Business of owner@alnoor.test';
    Reviews::get($this->session, Incoming::BASE)->assertOk()->assertExactJson([
        'items' => [
            ['id' => $second, 'reference' => Incoming::reference(3), 'business_name' => $name, 'status' => 'pending', 'total' => '40.00'],
            ['id' => $first, 'reference' => Incoming::reference(1), 'business_name' => $name, 'status' => 'pending', 'total' => '40.00'],
            ['id' => $old, 'reference' => Incoming::reference(4), 'business_name' => $name, 'status' => 'ready', 'total' => '40.00'],
        ],
        'total' => 3,
    ]);
});

test('ac_7_2', function () {
    Event::fake([BroadcastNotificationCreated::class]);
    $order = ($this->order)();

    Incoming::act($this->session, $order, 'confirmation')->assertOk()->assertJsonPath('code', 'OrderConfirmed');

    expect(Incoming::status($order))->toBe('confirmed')
        ->and(Incoming::stock($this->rice))->toBe(6)
        ->and(DB::table('order_status_changes')->where('order_id', $order)->count())->toBe(2)
        ->and(Incoming::lastChange($order))->toBe(($this->change)('pending', 'confirmed'))
        ->and(Incoming::told())->toEqual([['user' => $this->storeUser, 'type' => 'order.status_changed',
            'data' => ['reference' => Incoming::reference(1), 'order_id' => $order, 'status' => 'confirmed']]]);
    Event::assertDispatchedTimes(BroadcastNotificationCreated::class, 1);
});

test('ac_7_3', function () {
    $order = ($this->order)('confirmed');

    Incoming::act($this->session, $order, 'readiness')->assertOk()->assertJsonPath('code', 'OrderReady');

    expect(Incoming::status($order))->toBe('ready')
        ->and(Incoming::stock($this->rice))->toBe(10)
        ->and(Incoming::lastChange($order))->toBe(($this->change)('confirmed', 'ready'))
        ->and(Incoming::told())->toEqual([['user' => $this->storeUser, 'type' => 'order.status_changed',
            'data' => ['reference' => Incoming::reference(1), 'order_id' => $order, 'status' => 'ready']]]);
});

test('ac_7_4', function () {
    $order = ($this->order)('ready');

    Incoming::act($this->session, $order, 'completion')->assertOk()->assertJsonPath('code', 'OrderCompleted');

    expect(Incoming::status($order))->toBe('completed')
        ->and(Incoming::stock($this->rice))->toBe(10)
        ->and(Incoming::lastChange($order))->toBe(($this->change)('ready', 'completed'))
        ->and(Incoming::told())->toEqual([['user' => $this->storeUser, 'type' => 'order.status_changed',
            'data' => ['reference' => Incoming::reference(1), 'order_id' => $order, 'status' => 'completed']]]);
});

test('ac_7_5', function (string $action) {
    ($this->order)();
    $before = Incoming::snapshot();

    Incoming::act($this->session, $before[0][0]['id'], $action)->assertStatus(409)->assertJsonPath('code', 'InvalidTransition');

    expect(Incoming::snapshot())->toBe($before);
})->with(['readiness', 'completion']);

test('ac_7_6', function (array $body) {
    $order = ($this->order)();
    $before = Incoming::snapshot();

    Incoming::act($this->session, $order, 'rejection', $body)
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonPath('details.errors', ['reason' => 'Enter the reason.']);

    expect(Incoming::snapshot())->toBe($before);
})->with(['no reason' => [[]], 'an empty reason' => [['reason' => '']], 'only spaces and tatweel' => [['reason' => " \u{0640}\u{200B} "]]]);

test('ac_7_7', function () {
    $order = ($this->order)();

    Incoming::act($this->session, $order, 'rejection', ['reason' => '  نفد المنتج من المخزن.  '])->assertOk()->assertJsonPath('code', 'OrderRejected');

    expect(Incoming::status($order))->toBe('rejected')
        ->and(Incoming::stock($this->rice))->toBe(10)
        ->and(Incoming::lastChange($order))->toBe(($this->change)('pending', 'rejected', 'supplier_reason', 'نفد المنتج من المخزن.'))
        ->and(Incoming::told())->toEqual([['user' => $this->storeUser, 'type' => 'order.status_changed',
            'data' => ['reference' => Incoming::reference(1), 'order_id' => $order, 'status' => 'rejected',
                'reason_code' => 'supplier_reason', 'reason' => 'نفد المنتج من المخزن.']]]);
});

test('ac_7_8', function (string $action, string $status) {
    [$otherUser] = Browse::supplier('شركة النور للتجارة');
    $order = ($this->order)($status);
    $before = Incoming::snapshot();

    Incoming::act(Orders::session($otherUser), $order, $action, ['reason' => 'x'])->assertStatus(404)->assertJsonPath('code', 'NotFound');

    expect(Incoming::snapshot())->toBe($before);
})->with([['confirmation', 'pending'], ['rejection', 'pending'], ['readiness', 'confirmed'], ['completion', 'ready']]);

test('ac_7_9', function (string $status) {
    $order = ($this->order)($status);
    $before = Incoming::snapshot();

    foreach (['confirmation', 'rejection', 'readiness', 'completion'] as $action) {
        Incoming::act($this->session, $order, $action, ['reason' => 'x'])->assertStatus(409)->assertJsonPath('code', 'InvalidTransition');
    }

    expect(Incoming::snapshot())->toBe($before);
})->with(['completed', 'rejected', 'cancelled']);

test('ac_7_10', function () {
    $oil = Cart::product($this->supplier, $this->category, 'Oil', '5.00', 50);
    $order = Incoming::order($this->supplier, $this->store, [$oil => 2, $this->rice => 4]);
    DB::table('products')->where('id', $this->rice)->update(['stock_quantity' => 3]);
    $before = Incoming::snapshot();

    Incoming::act($this->session, $order, 'confirmation')
        ->assertStatus(409)
        ->assertJsonPath('code', 'InsufficientStock')
        ->assertJsonPath('details', ['lines' => [['product_id' => $this->rice, 'name' => 'Rice', 'stock' => 3, 'quantity' => 4]]]);

    expect(Incoming::snapshot())->toBe($before);
});

test('ac_7_13', function () {
    $order = ($this->order)();

    $this->travelTo('2026-12-30 09:59:00');
    $this->artisan('stocklink:expire-orders')->assertSuccessful();
    expect(Incoming::status($order))->toBe('pending')->and(Incoming::told())->toBe([]);

    $this->travelTo('2026-12-30 10:00:00');
    $this->artisan('stocklink:expire-orders')->assertSuccessful();
    $data = ['reference' => Incoming::reference(1), 'order_id' => $order, 'status' => 'cancelled', 'reason_code' => 'expired'];
    expect(Incoming::status($order))->toBe('cancelled')
        ->and(Incoming::stock($this->rice))->toBe(10)
        ->and(Incoming::lastChange($order))->toBe(array_merge(($this->change)('pending', 'cancelled', 'expired'), ['changed_at' => '2026-12-30 10:00:00']))
        ->and(Incoming::told())->toEqual([
            ['user' => $this->storeUser, 'type' => 'order.status_changed', 'data' => $data],
            ['user' => $this->supplierUser, 'type' => 'order.status_changed', 'data' => $data],
        ]);

    $this->artisan('stocklink:expire-orders')->assertSuccessful();
    expect(Incoming::told())->toHaveCount(2);
});

test('ac_7_14', function (string $action, array $body) {
    $order = ($this->order)('pending', now()->subHours(73));

    Incoming::act($this->session, $order, $action, $body)->assertStatus(409)->assertJsonPath('code', 'OrderExpired');

    expect(Incoming::status($order))->toBe('cancelled')
        ->and(Incoming::stock($this->rice))->toBe(10)
        ->and(Incoming::lastChange($order))->toBe(($this->change)('pending', 'cancelled', 'expired'))
        ->and(array_column(Incoming::told(), 'user'))->toBe([$this->storeUser, $this->supplierUser]);
})->with(['confirm' => ['confirmation', []], 'reject' => ['rejection', ['reason' => 'x']], 'reject with no reason' => ['rejection', []]]);
