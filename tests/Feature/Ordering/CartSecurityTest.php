<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

/* Story 5 threat model (docs/lifecycle/threat-model/story-5.md) and the limits of spec 4.1. */
beforeEach(function () {
    [$this->storeUser, $this->store] = Cart::store('owner@alnoor.test');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    [, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->product = Cart::product($this->supplier, $this->category, 'Rice', '10.00');
});

test('sec_5_body_store_id_ignored', function () {
    [$otherUser] = Cart::store('owner@other.test');

    Cart::add($this->store, $this->product, 2, ['store_id' => Cart::storeRow($otherUser)])->assertOk();

    expect(Cart::lines($this->storeUser))->toBe([$this->product => 2])
        ->and(Cart::lines($otherUser))->toBe([]);
});

test('sec_5_client_price_ignored', function () {
    Cart::add($this->store, $this->product, 2, ['price' => '0.01', 'price_seen' => '0.01'])->assertOk();

    $line = Reviews::get($this->store, Cart::BASE)->json('groups.0.lines.0');
    expect($line['price'])->toBe('10.00')
        ->and($line['subtotal'])->toBe('20.00')
        ->and((string) DB::table('cart_items')->value('price_seen'))->toBe('10.00');
});

test('sec_5_other_store_line_returns_404', function () {
    [$otherUser, $other] = Cart::store('owner@other.test');
    Cart::add($other, $this->product, 3)->assertOk();
    $line = Cart::lineId($otherUser, $this->product);
    $before = Cart::snapshot();

    Cart::change($this->store, $line, 1)->assertStatus(404)->assertJsonPath('code', 'NotFound');
    Cart::remove($this->store, $line)->assertStatus(404)->assertJsonPath('code', 'NotFound');
    Cart::change($this->store, 'abc', 1)->assertStatus(404)->assertJsonPath('code', 'NotFound');
    Cart::remove($this->store, '99999999999999999999')->assertStatus(404)->assertJsonPath('code', 'NotFound');

    expect(Cart::snapshot())->toBe($before)
        ->and(Reviews::get($this->store, Cart::BASE)->json('line_count'))->toBe(0);
});

test('sec_5_201st_line_returns_validation_error', function () {
    $store = Cart::storeRow($this->storeUser);
    $rows = [];
    foreach (range(1, 200) as $i) {
        $product = Cart::product($this->supplier, $this->category, sprintf('Item %03d', $i));
        $rows[] = ['store_id' => $store, 'product_id' => $product, 'quantity' => 1, 'price_seen' => '10.00'];
    }
    DB::table('cart_items')->insert($rows);

    Cart::add($this->store, $this->product, 1)
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonStructure(['details' => ['errors' => ['cart']]]);
    expect(DB::table('cart_items')->count())->toBe(200);

    Cart::add($this->store, $rows[0]['product_id'], 1)->assertOk();
    expect(DB::table('cart_items')->count())->toBe(200)
        ->and(Cart::lines($this->storeUser)[$rows[0]['product_id']])->toBe(2);
});

test('sec_5_visitor_gets_401', function () {
    Reviews::get(null, Cart::BASE)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Cart::add(null, $this->product, 1)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Cart::change(null, 1, 1)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Cart::remove(null, 1)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');

    expect(Cart::snapshot())->toBe([]);
});

test('sec_5_supplier_and_admin_get_forbidden', function (string $role) {
    $session = $role === 'admin' ? Reviews::adminSession()[1] : Reviews::memberSession('supplier');
    Cart::add($this->store, $this->product, 1)->assertOk();
    $line = Cart::lineId($this->storeUser, $this->product);
    $before = Cart::snapshot();

    Reviews::get($session, Cart::BASE)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Cart::add($session, $this->product, 1)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Cart::change($session, $line, 1)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Cart::remove($session, $line)->assertStatus(403)->assertJsonPath('code', 'Forbidden');

    expect(Cart::snapshot())->toBe($before);
})->with(['supplier', 'admin']);

test('sec_5_quantity_limit', function () {
    $large = Cart::product($this->supplier, $this->category, 'Water', '1.00', stock: 1_000_000);

    Cart::add($this->store, $large, 1_000_001)
        ->assertStatus(422)
        ->assertJsonStructure(['details' => ['errors' => ['quantity']]]);
    expect(Cart::snapshot())->toBe([]);

    Cart::add($this->store, $large, 1_000_000)->assertOk();
    expect(Cart::lines($this->storeUser))->toBe([$large => 1_000_000])
        ->and(Reviews::get($this->store, Cart::BASE)->json('total'))->toBe('1000000.00');
});

/* The quantity is written into the JSON text as it is, so 2.0 reaches the server as 2.0 (PHP would send 2). */
test('sec_5_quantity_must_be_a_whole_number', function (string $quantity) {
    $send = function (string $method, string $uri, string $body) {
        Accounts::forgetRequest();

        return $this->withCredentials()->withCookie(config('session.cookie'), $this->store)->call($method, $uri, [], $this->prepareCookiesForJsonRequest(), [],
            $this->transformHeadersToServerVars(Accounts::SPA + ['Accept' => 'application/json', 'Content-Type' => 'application/json']),
            $body);
    };

    $send('POST', Cart::LINES, "{\"product_id\": {$this->product}, \"quantity\": {$quantity}}")
        ->assertStatus(422)
        ->assertJsonStructure(['details' => ['errors' => ['quantity']]]);
    Cart::add($this->store, $this->product, 1)->assertOk();

    $send('PATCH', Cart::LINES.'/'.Cart::lineId($this->storeUser, $this->product), "{\"quantity\": {$quantity}}")
        ->assertStatus(422)
        ->assertJsonStructure(['details' => ['errors' => ['quantity']]]);
    expect(Cart::lines($this->storeUser))->toBe([$this->product => 1]);
})->with(['text' => ['"2"'], 'missing' => ['null'], 'boolean' => ['true'], 'whole float' => ['2.0'], 'exponent' => ['2e0'], 'list' => ['[2]']]);

test('sec_5_product_id_is_checked', function () {
    Cart::add($this->store, 'abc', 1)
        ->assertStatus(422)
        ->assertJsonStructure(['details' => ['errors' => ['product_id']]]);
    Cart::add($this->store, 999999, 1)->assertStatus(409)->assertJsonPath('code', 'ProductUnavailable');

    expect(Cart::snapshot())->toBe([]);
});

test('sec_5_change_of_an_unavailable_product_is_refused', function () {
    Cart::add($this->store, $this->product, 2)->assertOk();
    DB::table('products')->where('id', $this->product)->update(['is_active' => false]);

    Cart::change($this->store, Cart::lineId($this->storeUser, $this->product), 1)
        ->assertStatus(409)
        ->assertJsonPath('code', 'ProductUnavailable');

    expect(Cart::lines($this->storeUser))->toBe([$this->product => 2]);
});

test('sec_5_response_fields_are_exact', function () {
    Cart::add($this->store, $this->product, 2)->assertOk();

    $cart = Reviews::get($this->store, Cart::BASE)->json();

    expect(array_keys($cart))->toBe(['groups', 'line_count', 'total'])
        ->and(array_keys($cart['groups'][0]))->toBe(['supplier', 'lines', 'subtotal'])
        ->and(array_keys($cart['groups'][0]['supplier']))->toBe(['id', 'business_name'])
        ->and(array_keys($cart['groups'][0]['lines'][0]))->toBe(['id', 'product_id', 'name', 'unit', 'price', 'quantity', 'subtotal'])
        ->and(json_encode($cart))->not->toContain('@')->not->toContain('059')->not->toContain('562-');
});

test('sec_5_database_rejects_bad_lines', function (array $row) {
    $store = Cart::storeRow($this->storeUser);
    $line = ['store_id' => $store, 'product_id' => $this->product, 'quantity' => 1, 'price_seen' => '10.00'];
    DB::table('cart_items')->insert($line);
    $line['product_id'] = Cart::product($this->supplier, $this->category, 'Oil');

    expect(fn () => DB::transaction(fn () => DB::table('cart_items')->insert(array_merge($line, $row))))
        ->toThrow(QueryException::class);
    expect(DB::table('cart_items')->count())->toBe(1);
})->with([
    'zero quantity' => [['quantity' => 0]],
    'over the limit' => [['quantity' => 1_000_001]],
    'free price' => [['price_seen' => '0.00']],
]);

test('sec_5_database_keeps_one_line_per_product', function () {
    $line = ['store_id' => Cart::storeRow($this->storeUser), 'product_id' => $this->product, 'quantity' => 1, 'price_seen' => '10.00'];
    DB::table('cart_items')->insert($line);

    expect(fn () => DB::transaction(fn () => DB::table('cart_items')->insert($line)))->toThrow(QueryException::class);
    expect(DB::table('cart_items')->count())->toBe(1);
});

test('sec_5_without_csrf_every_change_returns_419', function (string $method) {
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);
    $store = Cart::storeRow($this->storeUser);
    DB::table('cart_items')->insert(['store_id' => $store, 'product_id' => $this->product, 'quantity' => 1, 'price_seen' => '10.00']);
    $line = Cart::lineId($this->storeUser, $this->product);
    $before = Cart::snapshot();

    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $this->store)
        ->{$method.'Json'}($method === 'post' ? Cart::LINES : Cart::LINES."/{$line}", ['product_id' => $this->product, 'quantity' => 2], Accounts::SPA)
        ->assertStatus(419)
        ->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Cart::snapshot())->toBe($before);
})->with(['post', 'patch', 'delete']);
