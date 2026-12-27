<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Orders;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

/* Story 6 threat model (docs/lifecycle/threat-model/story-6.md), the limits of spec 4.1 and the database rules. */
beforeEach(function () {
    $this->travelTo('2026-12-27 10:00:00');
    [$this->storeUser, $this->store] = Cart::store('owner@alnoor.test');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    [, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->product = Cart::product($this->supplier, $this->category, 'Rice', '10.00');
    $this->order = function (string $key = 'given-order-1'): object {
        Cart::add($this->store, $this->product, 2)->assertOk();
        Orders::submit($this->store, $key, 'N')->assertStatus(201);

        return DB::table('orders')->orderByDesc('id')->first();
    };
});

test('sec_6_submits_only_session_store_cart', function () {
    [$otherUser, $other] = Cart::store('owner@other.test');
    Cart::add($other, $this->product, 5)->assertOk();
    Cart::add($this->store, $this->product, 2)->assertOk();

    Orders::submit($this->store, 'own-cart-0001', '', ['store_id' => Cart::storeRow($otherUser)])->assertStatus(201);

    expect(DB::table('orders')->pluck('store_id')->all())->toBe([Cart::storeRow($this->storeUser)])
        ->and((int) DB::table('order_items')->value('quantity'))->toBe(2)
        ->and(Cart::lines($otherUser))->toBe([$this->product => 5]);
});

test('sec_6_a_key_belongs_to_one_store', function () {
    ($this->order)('shared-key-1');
    [, $other] = Cart::store('owner@other.test');

    Orders::submit($other, 'shared-key-1', 'N')->assertStatus(409)->assertJsonPath('code', 'CartEmpty');
    Cart::add($other, $this->product, 1)->assertOk();
    Orders::submit($other, 'shared-key-1', 'N')->assertStatus(201);

    expect(DB::table('order_submissions')->count())->toBe(2);
});

test('sec_6_invalid_key_returns_422', function (string $key) {
    Cart::add($this->store, $this->product, 2)->assertOk();

    Orders::submit($this->store, $key)
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonStructure(['details' => ['errors' => ['idempotency_key']]]);

    expect(Orders::counts())->toBe(Orders::NOTHING);
})->with(['short' => ['abcdefg'], 'long' => [str_repeat('k', 101)], 'a space' => ['abcd efgh'], 'a quote' => ["abcdefgh'"]]);

test('sec_6_note_over_500_returns_422', function () {
    Cart::add($this->store, $this->product, 2)->assertOk();

    Orders::submit($this->store, 'note-key-0001', str_repeat('م', 501))
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonStructure(['details' => ['errors' => ['note']]]);
    expect(Orders::counts())->toBe(Orders::NOTHING);

    Orders::submit($this->store, 'note-key-0001', str_repeat('م', 500))->assertStatus(201);
    expect(mb_strlen(DB::table('orders')->value('notes')))->toBe(500);
});

test('sec_6_note_that_is_not_text_returns_422', function (mixed $note) {
    Cart::add($this->store, $this->product, 2)->assertOk();

    Orders::submit($this->store, 'note-key-0002', $note)->assertStatus(422)->assertJsonStructure(['details' => ['errors' => ['note']]]);

    expect(Orders::counts())->toBe(Orders::NOTHING);
})->with(['a list' => [['x']], 'a number' => [5], 'a null character' => ["a\0b"]]);

test('sec_6_note_is_stored_as_written', function () {
    Cart::add($this->store, $this->product, 2)->assertOk();

    Orders::submit($this->store, 'note-key-0003', '<script>alert(1)</script>')->assertStatus(201);

    expect(DB::table('orders')->value('notes'))->toBe('<script>alert(1)</script>');
});

test('sec_6_first_status_change_has_actor', function () {
    $order = ($this->order)();

    $changes = DB::table('order_status_changes')->get()->map(fn ($row) => (array) $row)->all();
    expect($changes)->toHaveCount(1)
        ->and($changes[0]['order_id'])->toBe($order->id)
        ->and($changes[0]['from_status'])->toBeNull()
        ->and($changes[0]['to_status'])->toBe('pending')
        ->and($changes[0]['changed_by'])->toBe($this->storeUser)
        ->and($changes[0]['reason_code'])->toBeNull()
        ->and($changes[0]['changed_at'])->toBe('2026-12-27 10:00:00')
        ->and($order->created_at)->toBe('2026-12-27 10:00:00')
        ->and(DB::table('order_submissions')->value('idempotency_key'))->toBe('given-order-1');
});

test('sec_6_rate_limit_returns_429', function () {
    [, $other] = Cart::store('owner@other.test');
    foreach (range(1, 10) as $i) {
        Orders::submit($this->store, "attempt-{$i}-key")->assertStatus(409)->assertJsonPath('code', 'CartEmpty');
    }
    Cart::add($this->store, $this->product, 1)->assertOk();

    $limited = Orders::submit($this->store, 'attempt-11-key')->assertStatus(429)->assertJsonPath('code', 'RateLimited');

    expect((int) $limited->headers->get('Retry-After'))->toBeGreaterThan(0)->toBeLessThanOrEqual(60)
        ->and($limited->json('details'))->toBe([])
        ->and(Orders::counts())->toBe(Orders::NOTHING)
        ->and(Cart::lines($this->storeUser))->toBe([$this->product => 1]);

    Orders::submit($other, 'other-store-key')->assertStatus(409);

    $this->travel(61)->seconds();
    Orders::submit($this->store, 'attempt-11-key')->assertStatus(201);
});

test('sec_6_replay_not_rate_limited', function () {
    ($this->order)('replayed-key');

    foreach (range(1, 15) as $i) {
        Orders::submit($this->store, 'replayed-key', 'N')->assertStatus(200);
    }
    foreach (range(1, 9) as $i) {
        Orders::submit($this->store, "after-{$i}-key")->assertStatus(409);
    }
    Orders::submit($this->store, 'after-10-key')->assertStatus(429);

    Orders::submit($this->store, 'replayed-key', 'N')->assertStatus(200);
});

test('sec_6_sequence_exhausted_returns_503', function () {
    DB::table('order_reference_counters')->insert(['day' => '2026-12-27', 'last_value' => 999_998]);
    [, $second] = Browse::supplier('شركة النور للتجارة');
    Cart::add($this->store, $this->product, 1)->assertOk();
    Cart::add($this->store, Cart::product($second, $this->category, 'Soap'), 1)->assertOk();
    $before = Cart::snapshot();

    Orders::submit($this->store, 'sequence-0001')->assertStatus(503)->assertJsonPath('code', 'ReferenceSequenceExhausted');
    expect(Orders::counts())->toBe(Orders::NOTHING)
        ->and(Cart::snapshot())->toBe($before)
        ->and((int) DB::table('order_reference_counters')->value('last_value'))->toBe(999_998);

    Cart::remove($this->store, $before[1]['id'])->assertOk();
    expect(Orders::references(Orders::submit($this->store, 'sequence-0001')))->toBe(['SL-20261227-999999']);
});

test('sec_6_visitor_supplier_and_admin_cannot_submit', function () {
    Orders::submit(null, 'visitor-key-1')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Orders::submit(Reviews::memberSession('supplier'), 'supplier-key-1')->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Orders::submit(Reviews::adminSession()[1], 'admin-key-001')->assertStatus(403)->assertJsonPath('code', 'Forbidden');

    expect(Orders::counts())->toBe(Orders::NOTHING);
});

test('sec_6_without_csrf_returns_419', function () {
    Cart::add($this->store, $this->product, 1)->assertOk();
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);

    Orders::submit($this->store, 'csrf-key-0001')->assertStatus(419)->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Orders::counts())->toBe(Orders::NOTHING);
});

test('sec_6_response_fields_are_exact', function () {
    Cart::add($this->store, $this->product, 1)->assertOk();

    $body = Orders::submit($this->store, 'fields-key-01', 'N')->json();

    expect(array_keys($body))->toBe(['code', 'message', 'details'])
        ->and(array_keys($body['details']))->toBe(['orders'])
        ->and(array_keys($body['details']['orders'][0]))->toBe(['reference', 'business_name', 'total'])
        ->and(json_encode($body))->not->toContain('@')->not->toContain('059')->not->toContain('562-');
});

test('sec_6_no_route_deletes_orders', function () {
    $methods = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route) => str_contains($route->uri(), 'orders'))
        ->flatMap(fn (RouteDefinition $route) => $route->methods())
        ->unique();

    expect($methods->all())->toContain('POST')->not->toContain('DELETE');
});

test('sec_6_database_keeps_order_history', function (Closure $write) {
    $order = ($this->order)();
    $before = [DB::table('order_items')->get()->toArray(), DB::table('order_status_changes')->get()->toArray(), DB::table('orders')->get()->toArray()];

    expect(fn () => DB::transaction(fn () => $write->call($this, $order)))->toThrow(QueryException::class);

    expect([DB::table('order_items')->get()->toArray(), DB::table('order_status_changes')->get()->toArray(), DB::table('orders')->get()->toArray()])->toEqual($before);
})->with([
    'an order line is changed' => [fn () => DB::table('order_items')->update(['quantity' => 3, 'subtotal' => '30.00'])],
    'an order line is deleted' => [fn () => DB::table('order_items')->delete()],
    'a status change is changed' => [fn () => DB::table('order_status_changes')->update(['to_status' => 'confirmed'])],
    'a status change is deleted' => [fn () => DB::table('order_status_changes')->delete()],
    'an order is deleted' => [fn () => DB::table('orders')->delete()],
    'its product is deleted' => [fn () => DB::table('products')->where('id', $this->product)->delete()],
    'its supplier is deleted' => [fn () => DB::table('suppliers')->where('id', $this->supplier)->delete()],
    'its store is deleted' => [fn () => DB::table('stores')->where('user_id', $this->storeUser)->delete()],
]);

test('sec_6_database_rejects_bad_orders', function (string $table, array $change) {
    $order = ($this->order)();
    $row = (array) DB::table($table)->orderByDesc($table === 'order_reference_counters' ? 'day' : 'id')->first();
    unset($row['id']);
    if ($table === 'orders') {
        // Everything else is valid: another submission of the same store and a free reference.
        $row = ['submission_id' => DB::table('order_submissions')->insertGetId([
            'store_id' => $order->store_id, 'idempotency_key' => 'another-key-1', 'note_hash' => str_repeat('a', 64), 'created_at' => now(),
        ]), 'reference_number' => 'SL-20261227-000900'] + $row;
    }
    if ($table === 'order_submissions') {
        $row['idempotency_key'] = 'another-key-2';
    }
    if ($table === 'order_items') {
        $row['product_id'] = Cart::product($this->supplier, $this->category, 'Oil');
    }
    if ($table === 'order_reference_counters') {
        $row['day'] = '2026-12-30';
    }

    DB::beginTransaction();
    expect(DB::table($table)->insert($row))->toBeTrue();
    DB::rollBack();
    expect(fn () => DB::transaction(fn () => DB::table($table)->insert(array_merge($row, $change))))->toThrow(QueryException::class);
})->with([
    'unknown status' => ['orders', ['status' => 'shipped']],
    'wrong reference format' => ['orders', ['reference_number' => 'SL-1']],
    'a reference used before' => ['orders', ['reference_number' => 'SL-20261227-000001']],
    'free order' => ['orders', ['total_amount' => '0.00']],
    'long note' => ['orders', ['notes' => str_repeat('n', 501)]],
    'zero quantity' => ['order_items', ['quantity' => 0, 'subtotal' => '0.00']],
    'too large a quantity' => ['order_items', ['quantity' => 1_000_001, 'subtotal' => '10000010.00']],
    'free line' => ['order_items', ['unit_price' => '0.00', 'subtotal' => '0.00']],
    'wrong subtotal' => ['order_items', ['subtotal' => '19.99']],
    'a key used before' => ['order_submissions', ['idempotency_key' => 'given-order-1']],
    'a short key' => ['order_submissions', ['idempotency_key' => 'short']],
    'unknown next status' => ['order_status_changes', ['to_status' => 'shipped']],
    'unknown previous status' => ['order_status_changes', ['from_status' => 'shipped']],
    'unknown reason' => ['order_status_changes', ['reason_code' => 'bored']],
    'rejection without a reason text' => ['order_status_changes', ['reason_code' => 'supplier_reason', 'reason_text' => ' ']],
    'sequence over the limit' => ['order_reference_counters', ['last_value' => 1_000_000]],
]);

test('sec_6_database_keeps_lines_with_their_supplier', function () {
    $order = ($this->order)();
    [, $other] = Browse::supplier('شركة النور للتجارة');
    $foreign = Cart::product($other, $this->category, 'Soap');
    $line = ['order_id' => $order->id, 'product_id' => $foreign, 'quantity' => 1, 'unit_price' => '10.00', 'subtotal' => '10.00'];

    foreach ([$this->supplier, $other] as $supplier) {
        expect(fn () => DB::transaction(fn () => DB::table('order_items')->insert($line + ['supplier_id' => $supplier])))
            ->toThrow(QueryException::class);
    }
    expect(DB::table('order_items')->count())->toBe(1);
});
