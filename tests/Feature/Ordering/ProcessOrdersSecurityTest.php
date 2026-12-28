<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Incoming;
use Tests\Support\Orders;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

/* Story 7 threat model (docs/lifecycle/threat-model/story-7.md) and the limits of spec 4.1. */
beforeEach(function () {
    $this->travelTo('2026-12-27 10:00:00');
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->session = Orders::session($this->supplierUser);
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    $this->rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00', 1000);
    $this->order = fn (string $status = 'pending', ?DateTimeInterface $at = null) => Incoming::order(
        $this->supplier, $this->store, [$this->rice => 4], $status, at: $at);
});

const ACTIONS = ['confirmation', 'rejection', 'readiness', 'completion'];

test('sec_7_response_fields_are_exact', function () {
    ($this->order)();

    $body = Reviews::get($this->session, Incoming::BASE.'?status=ready&supplier_id=9')->assertOk()->json();

    expect(array_keys($body))->toBe(['items', 'total'])
        ->and($body['items'])->toHaveCount(1)
        ->and(array_keys($body['items'][0]))->toBe(['id', 'reference', 'business_name', 'status', 'total'])
        ->and(json_encode($body['items'][0]))->not->toContain('0590000009')->not->toContain('111-111')->not->toContain('Member');
});

test('sec_7_status_change_update_and_delete_rejected', function (Closure $write) {
    $order = ($this->order)();
    Incoming::act($this->session, $order, 'confirmation')->assertOk();
    $before = Incoming::snapshot();

    expect(fn () => DB::transaction($write))->toThrow(QueryException::class);

    expect(Incoming::snapshot())->toBe($before);
})->with([
    'update' => [fn () => DB::table('order_status_changes')->where('to_status', 'confirmed')->update(['changed_by' => null])],
    'delete' => [fn () => DB::table('order_status_changes')->where('to_status', 'confirmed')->delete()],
]);

test('sec_7_reason_over_500_returns_422', function () {
    $order = ($this->order)();
    $before = Incoming::snapshot();

    Incoming::act($this->session, $order, 'rejection', ['reason' => str_repeat('م', 501)])
        ->assertStatus(422)
        ->assertJsonPath('details.errors', ['reason' => 'The reason is longer than allowed.']);
    expect(Incoming::snapshot())->toBe($before);

    Incoming::act($this->session, $order, 'rejection', ['reason' => ' '.str_repeat('م', 500).' '])->assertOk();
    expect(mb_strlen(Incoming::lastChange($order)['reason_text']))->toBe(500);
});

test('sec_7_reason_that_is_not_text_returns_422', function (mixed $reason) {
    $order = ($this->order)();
    $before = Incoming::snapshot();

    Incoming::act($this->session, $order, 'rejection', ['reason' => $reason])
        ->assertStatus(422)
        ->assertJsonPath('details.errors', ['reason' => 'The reason is not valid.']);

    expect(Incoming::snapshot())->toBe($before);
})->with(['a list' => [['x']], 'a number' => [5], 'a null character' => ["a\0b"]]);

test('sec_7_reason_sent_with_other_actions_is_ignored', function () {
    $order = ($this->order)();

    Incoming::act($this->session, $order, 'confirmation', ['reason' => 'x', 'status' => 'completed'])->assertOk();

    expect(Incoming::status($order))->toBe('confirmed')
        ->and(Incoming::lastChange($order)['reason_text'])->toBeNull();
});

test('sec_7_unknown_order_ids_return_404', function (string $id) {
    ($this->order)();
    $before = Incoming::snapshot();

    foreach (ACTIONS as $action) {
        Incoming::act($this->session, $id, $action, ['reason' => 'x'])->assertStatus(404)->assertJsonPath('code', 'NotFound');
    }

    expect(Incoming::snapshot())->toBe($before);
})->with(['no such order' => ['999999'], 'not a number' => ['abc'], 'negative' => ['-1'], 'too large' => ['99999999999999999999']]);

test('sec_7_only_a_supplier_uses_these_routes', function () {
    $order = ($this->order)();
    $before = Incoming::snapshot();
    $sessions = [401 => [null], 403 => [Orders::session($this->storeUser), Reviews::adminSession()[1]]];

    foreach ($sessions as $status => $group) {
        foreach ($group as $session) {
            Reviews::get($session, Incoming::BASE)->assertStatus($status);
            foreach (ACTIONS as $action) {
                Incoming::act($session, $order, $action, ['reason' => 'x'])
                    ->assertStatus($status)
                    ->assertJsonPath('code', $status === 401 ? 'Unauthenticated' : 'Forbidden');
            }
        }
    }

    expect(Incoming::snapshot())->toBe($before);
});

test('sec_7_actions_without_csrf_return_419', function (string $action) {
    $order = ($this->order)();
    $before = Incoming::snapshot();
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);

    Incoming::act($this->session, $order, $action, ['reason' => 'x'])->assertStatus(419)->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Incoming::snapshot())->toBe($before);
})->with(ACTIONS);

test('sec_7_rate_limit_returns_429', function () {
    $order = ($this->order)();
    foreach (range(1, 60) as $i) {
        Reviews::get($this->session, Incoming::BASE)->assertOk();
    }

    Incoming::act($this->session, $order, 'confirmation')->assertStatus(429)->assertJsonPath('code', 'RateLimited');

    expect(Incoming::status($order))->toBe('pending');
});

test('sec_7_list_page_has_50', function () {
    foreach (range(1, 51) as $i) {
        ($this->order)();
    }

    $first = Reviews::get($this->session, Incoming::BASE)->json();
    $second = Reviews::get($this->session, Incoming::BASE.'?page=2')->json();

    expect($first['total'])->toBe(51)
        ->and($first['items'])->toHaveCount(50)
        ->and($first['items'][0]['reference'])->toBe(Incoming::reference(51))
        ->and(array_column($second['items'], 'reference'))->toBe([Incoming::reference(1)]);
    foreach (['0', '3', '99999999999999999999'] as $page) {
        expect(Reviews::get($this->session, Incoming::BASE."?page={$page}")->assertOk()->json())->toBe(['items' => [], 'total' => 51]);
    }
});

test('sec_7_every_short_product_is_named_and_no_stock_is_taken', function () {
    $oil = Cart::product($this->supplier, $this->category, 'Oil', '5.00', 1);
    $salt = Cart::product($this->supplier, $this->category, 'Salt', '1.00', 0);
    $order = Incoming::order($this->supplier, $this->store, [$salt => 1, $this->rice => 4, $oil => 2]);

    Incoming::act($this->session, $order, 'confirmation')->assertStatus(409)->assertJsonPath('details.lines', [
        ['product_id' => $oil, 'name' => 'Oil', 'stock' => 1, 'quantity' => 2],
        ['product_id' => $salt, 'name' => 'Salt', 'stock' => 0, 'quantity' => 1],
    ]);

    expect([Incoming::stock($this->rice), Incoming::stock($oil), Incoming::stock($salt)])->toBe([1000, 1, 0]);
});

test('sec_7_confirming_takes_the_last_unit_of_a_deactivated_product', function () {
    $oil = Cart::product($this->supplier, $this->category, 'Oil', '5.00', 2, false);
    $order = Incoming::order($this->supplier, $this->store, [$oil => 2, $this->rice => 4]);

    Incoming::act($this->session, $order, 'confirmation')->assertOk();

    expect([Incoming::stock($this->rice), Incoming::stock($oil)])->toBe([996, 0]);
});

test('sec_7_expiry_runs_in_batches_of_100', function () {
    $orders = array_map(fn (int $i) => ($this->order)('pending', now()->subHours(80)->addSeconds($i)), range(1, 101));
    $fresh = ($this->order)('pending', now()->subHours(71));
    $confirmed = ($this->order)('confirmed', now()->subHours(80));
    $batches = [];
    DB::listen(function ($query) use (&$batches) {
        if (str_contains($query->sql, 'for update')) {
            $batches[] = $query->sql;
        }
    });

    $this->artisan('stocklink:expire-orders')->expectsOutputToContain('101')->assertSuccessful();

    expect(DB::table('orders')->whereIn('id', $orders)->where('status', 'cancelled')->count())->toBe(101)
        ->and(Incoming::status($fresh))->toBe('pending')
        ->and(Incoming::status($confirmed))->toBe('confirmed')
        ->and(DB::table('notifications')->count())->toBe(202)
        ->and($batches)->toHaveCount(2)
        ->and($batches[0])->toContain('limit 100')->toContain('skip locked');
});

test('sec_7_expiry_is_scheduled_every_minute', function () {
    $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains((string) $event->command, 'stocklink:expire-orders'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('* * * * *')
        ->and($events->first()->withoutOverlapping)->toBeTrue();
});
