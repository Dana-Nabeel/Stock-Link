<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Deactivation;
use Tests\Support\Incoming;
use Tests\Support\Reviews;

/* Story 11, what the administrator reads: the approved accounts (search and status filter) and one account. */
uses(RefreshDatabase::class);

beforeEach(function () {
    [, $this->admin] = Reviews::adminSession();
    $this->names = fn (string $query = '') => Reviews::get($this->admin, Deactivation::BASE.$query)->assertOk()->json('items.*.business_name');
});

test('ac_11_1_the_list_has_the_approved_accounts_by_name', function () {
    $store = Reviews::registration('owner@alnoor.test', 'store', 'approved', name: 'Sami Odeh', business: 'Beta Market');
    [$supplier] = Browse::supplier('Alpha Trading', status: 'suspended');
    Browse::supplier('Pending Trading', 'pending');
    Browse::supplier('Rejected Trading', 'rejected');

    $response = Reviews::get($this->admin, Deactivation::BASE)->assertOk();

    expect($response->json())->toBe([
        'items' => [
            ['id' => $supplier, 'role' => 'supplier', 'name' => 'Applicant Name', 'business_name' => 'Alpha Trading', 'status' => 'suspended'],
            ['id' => $store, 'role' => 'store', 'name' => 'Sami Odeh', 'business_name' => 'Beta Market', 'status' => 'active'],
        ],
        'total' => 2,
    ]);
});

test('ac_11_1_the_list_is_filtered_by_status', function () {
    Browse::supplier('Alpha');
    Browse::supplier('Beta', status: 'suspended');

    expect(($this->names)('?status=active'))->toBe(['Alpha'])
        ->and(($this->names)('?status=suspended'))->toBe(['Beta'])
        ->and(($this->names)('?status=other'))->toBe(['Alpha', 'Beta'])
        ->and(($this->names)('?status[]=active'))->toBe(['Alpha', 'Beta']);
});

test('ac_11_1_the_list_is_searched_by_business_name', function (string $search, array $found) {
    foreach (['شركة الأقصى', 'Al Majd Foods', '50% Off_Store', 'مؤسسة النور'] as $name) {
        Browse::supplier($name);
    }

    expect(($this->names)('?search='.rawurlencode($search)))->toEqualCanonicalizing($found);
})->with([
    'part of a name, any case' => ['majd', ['Al Majd Foods']],
    'spaces around' => ['  majd ', ['Al Majd Foods']],
    'Arabic letters written another way' => ['الاقصي', ['شركة الأقصى']],
    'a final ha for a ta marbuta' => ['مؤسسه', ['مؤسسة النور']],
    'a percent sign is a character' => ['%', ['50% Off_Store']],
    'an underscore is a character' => ['f_s', ['50% Off_Store']],
    'a backslash is a character' => ['\\', []],
    'nothing found' => ['zzz', []],
    'a null character finds nothing' => ["ma\0jd", []],
    'invalid text finds nothing' => ["\xFF", []],
    'blank finds all' => ['  ', ['شركة الأقصى', 'Al Majd Foods', '50% Off_Store', 'مؤسسة النور']],
]);

test('ac_11_1_search_and_status_work_together', function () {
    Browse::supplier('Alpha One');
    Browse::supplier('Alpha Two', status: 'suspended');
    Browse::supplier('Beta', status: 'suspended');

    $response = Reviews::get($this->admin, Deactivation::BASE.'?search=alpha&status=suspended')->assertOk();

    expect($response->json('items.*.business_name'))->toBe(['Alpha Two'])
        ->and($response->json('total'))->toBe(1);
});

test('ac_11_1_the_list_has_50_accounts_a_page', function () {
    $now = now();
    foreach (range(1, 51) as $n) {
        $user = DB::table('users')->insertGetId(['name' => 'Owner', 'email' => "store{$n}@alnoor.test", 'password' => 'x', 'role' => 'store',
            'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('stores')->insert(['user_id' => $user, 'business_name' => sprintf('Store %02d', $n), 'phone' => '059', 'approval_status' => 'approved',
            'registered_ip' => '10.0.0.9', 'decided_by' => $user, 'decided_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
    }

    expect(($this->names)())->toHaveCount(50)
        ->and(($this->names)('?page=2'))->toBe(['Store 51'])
        ->and(($this->names)('?page=text'))->toHaveCount(50);
    foreach (['3', '0', '99999999999999999999'] as $page) {
        Reviews::get($this->admin, Deactivation::BASE."?page={$page}")->assertOk()->assertExactJson(['items' => [], 'total' => 51]);
    }
});

test('ac_11_2_the_details_count_the_open_orders', function () {
    $this->freezeSecond();
    $storeUser = Accounts::member('owner@alnoor.test', 'store');
    $store = Cart::storeRow($storeUser);
    [$supplierUser, $supplier] = Browse::supplier('شركة المجد للتوزيع');
    $rice = Cart::product($supplier, Catalog::category('مواد غذائية', 'Groceries'), 'Rice');
    foreach (['pending', 'pending', 'confirmed', 'ready', 'completed', 'rejected', 'cancelled'] as $status) {
        Incoming::order($supplier, $store, [$rice => 1], $status);
    }
    $orders = ['pending' => 2, 'confirmed' => 1, 'ready' => 1];
    $user = DB::table('users')->where('id', $supplierUser)->first();

    expect(Reviews::get($this->admin, Deactivation::BASE."/{$supplierUser}")->assertOk()->json())->toBe([
        'id' => $supplierUser, 'role' => 'supplier', 'name' => $user->name, 'business_name' => 'شركة المجد للتوزيع', 'status' => 'active',
        'license_number' => '562-000-222', 'email' => $user->email, 'phone' => Reviews::profile($supplierUser)->phone,
        'approved_at' => now()->utc()->format(DATE_ATOM), 'open_orders' => $orders,
    ]);
    Reviews::get($this->admin, Deactivation::BASE."/{$storeUser}")->assertOk()
        ->assertJsonPath('role', 'store')->assertJsonPath('open_orders', $orders);
});

test('ac_11_2_the_orders_of_other_accounts_are_not_counted', function () {
    $store = Cart::storeRow(Accounts::member('owner@alnoor.test', 'store'));
    $other = Accounts::member('second@alnoor.test', 'store');
    [, $supplier] = Browse::supplier('Alpha');
    [$otherSupplier] = Browse::supplier('Beta');
    Incoming::order($supplier, $store, [Cart::product($supplier, Catalog::category('مواد غذائية', 'Groceries'), 'Rice') => 1]);

    foreach ([$other, $otherSupplier] as $user) {
        Reviews::get($this->admin, Deactivation::BASE."/{$user}")->assertOk()
            ->assertJsonPath('open_orders', ['pending' => 0, 'confirmed' => 0, 'ready' => 0]);
    }
});

test('sec_11_only_approved_accounts_have_details', function () {
    $ids = [
        Browse::supplier('Pending', 'pending')[0], Browse::supplier('Rejected', 'rejected')[0],
        Accounts::admin('second-admin@stocklink.test'), 999_999, 'text', '1.5', '99999999999999999999',
    ];

    foreach ($ids as $id) {
        Reviews::get($this->admin, Deactivation::BASE."/{$id}")->assertStatus(404)->assertJsonPath('code', 'NotFound');
    }
});
