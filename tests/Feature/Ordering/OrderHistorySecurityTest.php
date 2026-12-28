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

/* Story 8 threat model (docs/lifecycle/threat-model/story-8.md) and the limits of spec 4.1. */
beforeEach(function () {
    $this->travelTo('2026-12-28 10:00:00');
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    DB::table('stores')->where('id', $this->store)->update(['business_name' => 'سوبرماركت النور']);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->session = Orders::session($this->storeUser);
    $this->rice = Cart::product($this->supplier, Catalog::category('مواد غذائية', 'Groceries'), 'Rice', '10.00');
    $this->order = fn (string $status = 'pending', ?string $note = null, ?DateTimeInterface $at = null, array $last = []) => History::order(
        $this->supplier, $this->store, [$this->rice => 4], $status, $note, $at, $last);
    $this->open = fn (int $order) => Reviews::get($this->session, History::BASE."/{$order}")->assertOk()->json();
});

test('sec_8_visitor_gets_401', function () {
    $order = ($this->order)();

    foreach ([History::BASE, History::BASE."/{$order}"] as $uri) {
        Reviews::get(null, $uri)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    }
});

test('sec_8_only_a_store_reads_the_history', function () {
    $order = ($this->order)();

    foreach ([Orders::session($this->supplierUser), Reviews::adminSession()[1]] as $session) {
        foreach ([History::BASE, History::BASE."/{$order}"] as $uri) {
            Reviews::get($session, $uri)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
        }
    }
});

test('sec_8_timeline_fields_are_exact', function (string $status) {
    $body = ($this->open)(($this->order)($status, 'after 10 am'));

    expect(array_keys($body))->toBe(['id', 'reference', 'business_name', 'status', 'total', 'note', 'lines', 'timeline'])
        ->and($body['note'])->toBe('after 10 am');
    foreach ($body['timeline'] as $entry) {
        expect(array_keys($entry))->toBe(['status', 'changed_at', 'actor_role', 'actor_business_name', 'reason_code', 'reason_text']);
    }
    expect(json_encode($body))->not->toContain('@')->not->toContain('0590000')->not->toContain('111-111')
        ->not->toContain('562-000-222')->not->toContain('Member')->not->toContain('Applicant');
})->with(['pending', 'confirmed', 'ready', 'completed', 'rejected', 'cancelled']);

test('sec_8_rejection_shows_the_reason_of_the_supplier', function () {
    expect(($this->open)(($this->order)('rejected'))['timeline'][1])->toBe([
        'status' => 'rejected', 'changed_at' => '2026-12-28T10:10:00+00:00', 'actor_role' => 'supplier',
        'actor_business_name' => 'شركة المجد للتوزيع', 'reason_code' => 'supplier_reason', 'reason_text' => 'Out of stock until next week',
    ]);
});

test('sec_8_expired_order_names_the_system', function () {
    expect(($this->open)(($this->order)('cancelled'))['timeline'][1])->toBe([
        'status' => 'cancelled', 'changed_at' => '2026-12-31T10:00:00+00:00', 'actor_role' => 'system',
        'actor_business_name' => null, 'reason_code' => 'expired', 'reason_text' => null,
    ]);
});

test('sec_8_administrator_is_named_by_role_only', function (string $code) {
    $admin = Accounts::admin();
    $order = ($this->order)('cancelled', last: ['changed_by' => $admin, 'reason_code' => $code, 'reason_text' => 'internal remark']);

    expect(($this->open)($order)['timeline'][1])->toBe([
        'status' => 'cancelled', 'changed_at' => '2026-12-31T10:00:00+00:00', 'actor_role' => 'admin',
        'actor_business_name' => null, 'reason_code' => $code, 'reason_text' => null,
    ]);
})->with(['supplier_deactivated', 'store_deactivated']);

test('sec_8_steps_of_the_same_second_keep_their_order', function () {
    $order = Incoming::order($this->supplier, $this->store, [$this->rice => 1], 'completed');

    expect(array_column(($this->open)($order)['timeline'], 'status'))->toBe(['pending', 'confirmed', 'ready', 'completed']);
});

test('sec_8_history_page_has_50', function () {
    foreach (range(1, 51) as $i) {
        ($this->order)();
    }

    $first = Reviews::get($this->session, History::BASE)->assertOk()->json();
    $second = Reviews::get($this->session, History::BASE.'?page=2')->assertOk()->json();

    expect($first['total'])->toBe(51)
        ->and($first['items'])->toHaveCount(50)
        ->and($first['items'][0]['reference'])->toBe(History::reference(51))
        ->and(array_column($second['items'], 'reference'))->toBe([History::reference(1)]);
    foreach (['0', '3', '99999999999999999999'] as $page) {
        expect(Reviews::get($this->session, History::BASE."?page={$page}")->assertOk()->json())->toBe(['items' => [], 'total' => 51]);
    }
});

test('sec_8_other_parameters_are_ignored', function () {
    $other = Cart::storeRow(Accounts::member('owner@alamal.test', 'store'));
    History::order($this->supplier, $other, [$this->rice => 1]);
    ($this->order)();
    $plain = Reviews::get($this->session, History::BASE)->assertOk()->json();

    $crafted = Reviews::get($this->session, History::BASE."?store_id={$other}&status=ready&per_page=1000&sort=total")->assertOk()->json();

    expect($plain['total'])->toBe(1)->and($crafted)->toBe($plain);
});

test('sec_8_order_is_read_with_the_same_queries_whatever_its_size', function () {
    $category = Catalog::category('منظفات', 'Cleaning');
    $products = [];
    foreach (range(1, 10) as $i) {
        $products[Cart::product($this->supplier, $category, "Item {$i}")] = 1;
    }
    $orders = [($this->order)(), History::order($this->supplier, $this->store, $products, 'completed')];
    $reads = 0;
    DB::listen(function ($query) use (&$reads) {
        $reads += preg_match('/from "(orders|order_items|order_status_changes)"/', $query->sql);
    });

    $counts = array_map(function (int $order) use (&$reads) {
        $reads = 0;
        ($this->open)($order);

        return $reads;
    }, $orders);

    expect($counts)->toBe([3, 3]);
});

test('sec_8_reading_changes_nothing', function () {
    $order = ($this->order)('pending', null, now()->subHours(73));
    $before = Incoming::snapshot();

    expect(($this->open)($order)['status'])->toBe('pending');
    Reviews::get($this->session, History::BASE)->assertOk()->assertJsonPath('items.0.status', 'pending');

    expect(Incoming::snapshot())->toBe($before);
});

test('sec_8_history_has_no_write_route', function (string $method) {
    $order = ($this->order)();
    $before = Incoming::snapshot();
    Accounts::forgetRequest();

    $this->withCredentials()->withCookie(config('session.cookie'), $this->session)
        ->json($method, History::BASE."/{$order}", ['status' => 'cancelled'], Accounts::SPA)
        ->assertStatus(405);

    expect(Incoming::snapshot())->toBe($before);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

test('sec_8_rate_limit_returns_429', function () {
    $order = ($this->order)();
    foreach (range(1, 60) as $i) {
        Reviews::get($this->session, $i % 2 === 0 ? History::BASE : History::BASE."/{$order}")->assertOk();
    }

    Reviews::get($this->session, History::BASE)->assertStatus(429)->assertJsonPath('code', 'RateLimited')->assertHeader('Retry-After');
});
