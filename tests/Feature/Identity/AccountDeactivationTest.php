<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Deactivation;
use Tests\Support\Incoming;
use Tests\Support\Notices;
use Tests\Support\Orders;
use Tests\Support\Reviews;

/* Story 11 over HTTP: deactivate and reactivate an account. Sessions are stored in the database, as in production. */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    config(['session.driver' => 'database']);
    [$this->adminId, $this->admin] = Reviews::adminSession();
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
});

test('ac_11_1', function () {
    $reverb = Notices::reverb();
    [, $other] = Browse::supplier('شركة النور للتجارة');
    $browsers = [Deactivation::browser($this->supplierUser), Deactivation::browser($this->supplierUser)];
    $store = Deactivation::browser($this->storeUser);
    $open = fn () => DB::table('sessions')->where('user_id', $this->supplierUser)->count();
    expect($open())->toBe(2);

    Deactivation::act($this->admin, $this->supplierUser)->assertOk()
        ->assertJsonPath('code', 'AccountDeactivated');

    expect(Deactivation::status($this->supplierUser))->toBe('suspended')
        ->and($open())->toBe(0)
        ->and($reverb->paths())->toBe(["POST /apps/live-app/users/{$this->supplierUser}/terminate_connections"]);
    foreach ($browsers as $browser) {
        Reviews::get($browser, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    }
    expect(Reviews::get($store, Browse::DIRECTORY)->assertOk()->json('items.*.id'))->toBe([$other]);
    Accounts::forgetRequest();
    Accounts::login((string) DB::table('users')->where('id', $this->supplierUser)->value('email'))
        ->assertStatus(403)->assertJsonPath('code', 'AccountSuspended');
    // The administrator stays logged in.
    Reviews::get($this->admin, '/api/me')->assertOk();
});

test('ac_11_1_a_deleted_session_stays_out_after_reactivation', function () {
    $browser = Deactivation::browser($this->supplierUser);

    Deactivation::act($this->admin, $this->supplierUser)->assertOk();
    Deactivation::act($this->admin, $this->supplierUser, 'reactivation')->assertOk();

    Reviews::get($browser, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});

test('ac_11_2', function () {
    $stores = [$this->store];
    $users = [$this->storeUser];
    foreach (['second', 'third'] as $name) {
        $users[] = $user = Accounts::member("{$name}@alnoor.test", 'store');
        $stores[] = Cart::storeRow($user);
    }
    $rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00', 10);
    $orders = [
        Incoming::order($this->supplier, $stores[0], [$rice => 7]),
        Incoming::order($this->supplier, $stores[1], [$rice => 4], 'confirmed'),
        Incoming::order($this->supplier, $stores[2], [$rice => 2], 'ready'),
    ];
    $completed = Incoming::order($this->supplier, $stores[0], [$rice => 5], 'completed');
    $before = Incoming::lastChange($completed);

    Deactivation::act($this->admin, $this->supplierUser)->assertOk();

    foreach (['pending', 'confirmed', 'ready'] as $index => $from) {
        expect(Incoming::status($orders[$index]))->toBe('cancelled')
            ->and(Incoming::lastChange($orders[$index]))->toMatchArray([
                'from_status' => $from, 'to_status' => 'cancelled', 'changed_by' => $this->adminId,
                'reason_code' => 'supplier_deactivated', 'reason_text' => null,
            ]);
    }
    expect(Incoming::stock($rice))->toBe(16)
        ->and(Incoming::status($completed))->toBe('completed')
        ->and(Incoming::lastChange($completed))->toBe($before)
        ->and(Incoming::told())->toEqual(array_map(fn (int $index) => [
            'user' => $users[$index],
            'type' => 'order.cancelled_account_deactivated',
            'data' => ['reference' => Incoming::reference($index + 1), 'order_id' => $orders[$index], 'reason_code' => 'supplier_deactivated'],
        ], [0, 1, 2]));

    $session = Orders::session($this->storeUser);
    foreach ([
        'ar' => 'أُلغي طلبك SL-20261227-000001 لأن حساب المورّد أُوقف.',
        'en' => 'Your order SL-20261227-000001 was cancelled because the supplier\'s account was deactivated.',
    ] as $language => $text) {
        expect(Notices::get($session, '', $language)->assertOk()->json('items.0.text'))->toBe($text);
    }
});

test('ac_11_3', function () {
    $browser = Deactivation::browser($this->storeUser);
    [$secondUser, $second] = Browse::supplier('شركة النور للتجارة');
    $rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00', 5);
    $soap = Cart::product($second, $this->category, 'Soap', '7.00', 9);
    $confirmed = Incoming::order($this->supplier, $this->store, [$rice => 3], 'confirmed');
    $pending = Incoming::order($second, $this->store, [$soap => 2]);

    expect(DB::table('sessions')->where('user_id', $this->storeUser)->count())->toBe(1);

    Deactivation::act($this->admin, $this->storeUser)->assertOk();

    expect(Deactivation::status($this->storeUser))->toBe('suspended')
        ->and(DB::table('sessions')->where('user_id', $this->storeUser)->count())->toBe(0)
        ->and([Incoming::stock($rice), Incoming::stock($soap)])->toBe([8, 9]);
    Reviews::get($browser, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    foreach ([$confirmed, $pending] as $order) {
        expect(Incoming::status($order))->toBe('cancelled')
            ->and(Incoming::lastChange($order))->toMatchArray(['changed_by' => $this->adminId, 'reason_code' => 'store_deactivated']);
    }
    expect(Incoming::told())->toEqual([
        ['user' => $this->supplierUser, 'type' => 'order.cancelled_account_deactivated',
            'data' => ['reference' => Incoming::reference(1), 'order_id' => $confirmed, 'reason_code' => 'store_deactivated']],
        ['user' => $secondUser, 'type' => 'order.cancelled_account_deactivated',
            'data' => ['reference' => Incoming::reference(2), 'order_id' => $pending, 'reason_code' => 'store_deactivated']],
    ]);

    $session = Orders::session($this->supplierUser);
    foreach ([
        'ar' => 'أُلغي الطلب SL-20261227-000001 لأن حساب المتجر أُوقف.',
        'en' => 'Order SL-20261227-000001 was cancelled because the store\'s account was deactivated.',
    ] as $language => $text) {
        expect(Notices::get($session, '', $language)->assertOk()->json('items.0.text'))->toBe($text);
    }
});

test('ac_11_2_returned_stock_never_passes_the_most_a_product_can_have', function () {
    $rice = Cart::product($this->supplier, $this->category, 'Rice', '10.00', 999_999);
    Incoming::order($this->supplier, $this->store, [$rice => 4], 'confirmed');

    Deactivation::act($this->admin, $this->supplierUser)->assertOk();

    expect(Incoming::stock($rice))->toBe(1_000_000);
});

test('ac_11_2_the_live_alert_follows_the_commit', function () {
    $reverb = Notices::reverb();
    $rice = Cart::product($this->supplier, $this->category, 'Rice');
    $order = Incoming::order($this->supplier, $this->store, [$rice => 1]);

    Deactivation::act($this->admin, $this->supplierUser)->assertOk();

    $event = json_decode((string) $reverb->history[0]['request']->getBody(), true);
    $data = json_decode($event['data'], true);
    expect($reverb->paths()[1])->toBe("POST /apps/live-app/users/{$this->supplierUser}/terminate_connections")
        ->and($event['channels'] ?? [$event['channel']])->toBe(["private-users.{$this->storeUser}"])
        ->and($data['type'])->toBe('order.cancelled_account_deactivated')
        ->and($data['order_id'])->toBe($order)
        ->and($data['data'])->toEqual(['reference' => Incoming::reference(1), 'order_id' => $order, 'reason_code' => 'supplier_deactivated']);
});

test('ac_11_4', function () {
    $rice = Cart::product($this->supplier, $this->category, 'Rice');
    $order = Incoming::order($this->supplier, $this->store, [$rice => 1]);
    Deactivation::act($this->admin, $this->supplierUser)->assertOk();
    $told = Incoming::told();

    Deactivation::act($this->admin, $this->supplierUser, 'reactivation')->assertOk()
        ->assertJsonPath('code', 'AccountReactivated');

    expect(Deactivation::status($this->supplierUser))->toBe('active')
        ->and(Incoming::status($order))->toBe('cancelled')
        ->and(Incoming::told())->toBe($told);
    Reviews::get(Orders::session($this->supplierUser), '/api/me')->assertOk()->assertJsonPath('role', 'supplier');
});

test('ac_11_5', function () {
    $other = Accounts::admin('second-admin@stocklink.test');
    $before = Deactivation::snapshot();

    foreach ([$this->adminId, $other] as $id) {
        Deactivation::act($this->admin, $id)->assertStatus(403)->assertJsonPath('code', 'CannotDeactivateAdmin');
    }

    expect(Deactivation::snapshot())->toBe($before);
    Reviews::get($this->admin, '/api/me')->assertOk();
});

test('ac_11_6', function () {
    DB::table('users')->where('id', $this->supplierUser)->update(['status' => 'suspended']);
    $before = Deactivation::snapshot();

    Deactivation::act($this->admin, $this->supplierUser)->assertStatus(409)->assertJsonPath('code', 'AlreadySuspended');
    Deactivation::act($this->admin, $this->storeUser, 'reactivation')->assertStatus(409)->assertJsonPath('code', 'AlreadyActive');

    expect(Deactivation::snapshot())->toBe($before);
});

test('ac_11_7', function (string $role, string $approval) {
    $user = Reviews::registration('applicant@alnoor.test', $role, $approval);
    $before = Deactivation::snapshot();

    foreach (['deactivation', 'reactivation'] as $action) {
        Deactivation::act($this->admin, $user, $action)->assertStatus(403)
            ->assertJsonPath('code', 'NotApproved')
            ->assertJsonPath('message', 'This registration is not approved, so its account cannot be changed.');
    }

    expect(Deactivation::snapshot())->toBe($before);
})->with(['supplier', 'store'])->with(['pending', 'rejected']);

test('ac_11_8', function (string $role) {
    $session = Reviews::memberSession($role);
    $before = Deactivation::snapshot();

    foreach (['deactivation', 'reactivation'] as $action) {
        Deactivation::act($session, $this->storeUser, $action)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    }

    expect(Deactivation::snapshot())->toBe($before);
})->with(['supplier', 'store']);
