<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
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

/* Story 15 over HTTP, with its threat model. AC 15.9 is the browser test e2e_15_script_in_note_is_shown_as_text. */
beforeEach(function () {
    $this->travelTo('2026-12-27 10:00:00');
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->session = Orders::session($this->supplierUser);
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    $this->rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00');
    $this->oil = Cart::product($this->supplier, $this->category, 'Oil', '5.50');
    $this->order = fn (string $status = 'pending', ?string $note = 'after 10 am', ?DateTimeInterface $at = null) => Incoming::order(
        $this->supplier, $this->store, [$this->oil => 2, $this->rice => 4], $status, $note, $at);
    $this->open = fn (int|string $order) => Reviews::get($this->session, Incoming::BASE."/{$order}");
    $this->details = fn (int $order, string $status = 'pending') => [
        'id' => $order,
        'reference' => DB::table('orders')->where('id', $order)->value('reference_number'),
        'business_name' => 'Business of owner@alnoor.test',
        'status' => $status,
        'created_at' => '2026-12-27T10:00:00+00:00',
        'total' => '51.00',
        'note' => 'after 10 am',
        'lines' => [
            ['product_name' => 'Oil', 'unit' => 'carton', 'quantity' => 2, 'unit_price' => '5.50', 'subtotal' => '11.00'],
            ['product_name' => 'Rice', 'unit' => 'carton', 'quantity' => 4, 'unit_price' => '10.00', 'subtotal' => '40.00'],
        ],
    ];
});

test('ac_15_1', function () {
    $order = ($this->order)();

    expect(($this->open)($order)->assertOk()->json())->toBe(($this->details)($order));
});

test('ac_15_2', function () {
    ($this->open)(($this->order)('pending', null))->assertOk()->assertJsonPath('note', null);
});

test('ac_15_3', function () {
    $order = ($this->order)();
    DB::table('products')->where('id', $this->rice)->update(['name' => 'Brown rice', 'price' => '99.00', 'is_active' => false]);

    $body = ($this->open)($order)->assertOk()->json();

    expect($body['lines'][1])->toBe(['product_name' => 'Brown rice', 'unit' => 'carton', 'quantity' => 4, 'unit_price' => '10.00', 'subtotal' => '40.00'])
        ->and($body['total'])->toBe('51.00');
});

test('ac_15_4', function (string $status) {
    $order = ($this->order)($status);

    expect(($this->open)($order)->assertOk()->json())->toBe(($this->details)($order, $status));
})->with(['pending', 'confirmed', 'ready', 'completed', 'rejected', 'cancelled']);

test('ac_15_5', function () {
    [, $other] = Browse::supplier('شركة النور للتجارة');
    $foreign = Incoming::order($other, $this->store, [Cart::product($other, $this->category, 'Soap') => 1]);

    $bodies = array_map(fn (int|string $id) => ($this->open)($id)->assertStatus(404)->json(), [$foreign, 999999, 'abc', ($this->order)().'abc', '99999999999999999999']);

    expect($bodies[0]['code'])->toBe('NotFound')
        ->and(array_unique(array_map(json_encode(...), $bodies)))->toHaveCount(1);
});

test('ac_15_6', function () {
    $order = ($this->order)();

    foreach ([Orders::session($this->storeUser), Reviews::adminSession()[1]] as $session) {
        Reviews::get($session, Incoming::BASE."/{$order}")->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    }
});

test('ac_15_7', function () {
    Reviews::get(null, Incoming::BASE.'/'.($this->order)())->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});

test('ac_15_8', function () {
    $order = ($this->order)('pending', 'after 10 am', now()->subHours(73));
    $before = Incoming::snapshot();

    ($this->open)($order)->assertOk()->assertJsonPath('status', 'pending');

    expect(Incoming::snapshot())->toBe($before);
});

test('sec_15_response_has_no_store_contact_data', function () {
    $body = ($this->open)(($this->order)())->assertOk()->json();
    unset($body['business_name']);

    expect(json_encode($body))->not->toContain('@')->not->toContain('0590000009')->not->toContain('111-111')->not->toContain('Member');
});

test('sec_15_logs_contain_no_note', function () {
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $entry) use (&$logged) {
        $logged[] = $entry->message.json_encode($entry->context);
    });
    $order = ($this->order)('pending', 'private-note-text');

    ($this->open)($order)->assertOk();
    Incoming::act($this->session, $order, 'rejection', ['reason' => 'private-reason-text'])->assertOk();

    expect(implode("\n", $logged))->not->toContain('private-note-text')->not->toContain('private-reason-text');
});

test('sec_15_rate_limit_returns_429', function () {
    $order = ($this->order)();
    foreach (range(1, 60) as $i) {
        ($this->open)($order)->assertOk();
    }

    ($this->open)($order)->assertStatus(429)->assertJsonPath('code', 'RateLimited');
});

test('sec_15_lines_are_read_in_one_query', function () {
    $order = ($this->order)();
    $reads = 0;
    DB::listen(function ($query) use (&$reads) {
        $reads += str_contains($query->sql, 'order_items') ? 1 : 0;
    });

    ($this->open)($order)->assertOk()->assertJsonCount(2, 'lines');

    expect($reads)->toBe(1);
});

test('sec_15_note_keeps_its_line_breaks_and_markup', function () {
    $note = "<script>document.title = \"x\"</script>\nالسطر الثاني";

    ($this->open)(($this->order)('pending', $note))->assertOk()->assertJsonPath('note', $note);
});
