<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Catalog;
use Tests\Support\Products;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

/* Story 3 threat model (docs/lifecycle/threat-model/story-3.md). */
beforeEach(function () {
    $this->supplier = Reviews::memberSession('supplier');
    $this->supplierId = Products::userId('supplier-member@stocklink.test');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    $this->product = ['name' => 'Rice 5 kg', 'category_id' => $this->category, 'unit' => 'carton', 'price' => '12.50', 'stock_quantity' => 40];
});

test('sec_3_body_supplier_id_ignored', function () {
    $otherId = Reviews::registration('sales@other.test', 'supplier', 'approved');

    $id = Reviews::post($this->supplier, Products::BASE, $this->product + ['supplier_id' => Products::supplierRow($otherId)])
        ->assertStatus(201)->json('details.id');

    expect((int) DB::table('products')->where('id', $id)->value('supplier_id'))->toBe(Products::supplierRow($this->supplierId));
});

test('sec_3_out_of_range_numbers_return_422', function (string $field, mixed $value) {
    Reviews::post($this->supplier, Products::BASE, array_merge($this->product, [$field => $value]))
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonPath('details.errors', fn (array $errors) => array_keys($errors) === [$field]);

    expect(DB::table('products')->count())->toBe(0);
})->with([
    'price above 99,999,999.99' => ['price', '100000000.00'],
    'price with 3 decimals' => ['price', '12.345'],
    'stock above 1,000,000' => ['stock_quantity', 1000001],
    'name of 151 characters' => ['name', str_repeat('ن', 151)],
]);

test('sec_3_database_rejects_invalid_rows', function (array $changes) {
    $row = array_merge([
        'supplier_id' => Products::supplierRow($this->supplierId), 'category_id' => $this->category, 'name' => 'Rice',
        'unit' => 'carton', 'price' => '12.50', 'stock_quantity' => 40, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ], $changes);

    expect(fn () => DB::table('products')->insert($row))->toThrow(QueryException::class);
})->with([
    'price zero' => [['price' => '0.00']],
    'negative stock' => [['stock_quantity' => -1]],
    'stock above the limit' => [['stock_quantity' => 1000001]],
    'blank name' => [['name' => '  ']],
]);

test('sec_3_price_change_writes_audit_entry', function () {
    [$product] = Catalog::products($this->supplierId, $this->category, 1);

    Products::patch($this->supplier, Products::BASE."/{$product}", ['price' => '15.00'])->assertOk();
    Products::patch($this->supplier, Products::BASE."/{$product}", ['price' => '15', 'stock_quantity' => 30])->assertOk();

    $entries = DB::table('audit_log')->get();
    expect($entries)->toHaveCount(1)
        ->and((int) $entries[0]->actor_id)->toBe($this->supplierId)
        ->and($entries[0]->action)->toBe('product.price_changed')
        ->and($entries[0]->target_type)->toBe('product')
        ->and((int) $entries[0]->target_id)->toBe($product)
        ->and(json_decode($entries[0]->old_values, true))->toBe(['price' => '12.50'])
        ->and(json_decode($entries[0]->new_values, true))->toBe(['price' => '15.00']);
});

test('sec_3_csp_header_present', function () {
    $csp = Reviews::get($this->supplier, Products::BASE)->assertOk()->headers->get('Content-Security-Policy');

    expect($csp)->toContain("frame-ancestors 'none'")->toContain('script-src')->not->toContain("script-src 'unsafe-inline'");
});

test('sec_3_supplier_list_is_paginated', function () {
    $ids = Catalog::products($this->supplierId, $this->category, 120);
    $page = fn (string $query) => Reviews::get($this->supplier, Products::BASE.$query)->assertOk();

    expect($page('')->json('items'))->toHaveCount(50)
        ->and($page('')->json('total'))->toBe(120)
        ->and(array_column($page('?page=1')->json('items'), 'id'))->toBe(array_slice(array_reverse($ids), 0, 50))
        ->and(array_column($page('?page=3')->json('items'), 'id'))->toBe(array_slice(array_reverse($ids), 100, 20))
        ->and($page('?page=4')->json('items'))->toBe([])
        ->and($page('?page=0')->json('items'))->toBe([])
        ->and($page('?page=0')->json('total'))->toBe(120);
});

test('sec_3_list_shows_only_the_suppliers_own_products', function () {
    $otherId = Reviews::registration('sales@other.test', 'supplier', 'approved');
    Catalog::products($otherId, $this->category, 2);
    $own = Catalog::products($this->supplierId, $this->category, 1);

    expect(array_column(Reviews::get($this->supplier, Products::BASE)->json('items'), 'id'))->toBe($own)
        ->and(Reviews::get($this->supplier, Products::BASE)->json('total'))->toBe(1);
});

test('sec_3_store_and_admin_get_forbidden', function (string $role) {
    $session = $role === 'admin' ? Reviews::adminSession()[1] : Reviews::memberSession('store');
    [$product] = Catalog::products($this->supplierId, $this->category, 1);
    $before = Products::snapshot();

    Reviews::get($session, Products::BASE)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Reviews::post($session, Products::BASE, $this->product)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Products::patch($session, Products::BASE."/{$product}", ['price' => '1.00'])->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Reviews::post($session, Products::BASE."/{$product}/deactivation")->assertStatus(403)->assertJsonPath('code', 'Forbidden');

    expect(Products::snapshot())->toBe($before);
})->with(['store', 'admin']);

test('sec_3_visitor_gets_unauthenticated', function () {
    Reviews::get(null, Products::BASE)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Reviews::post(null, Products::BASE, $this->product)->assertStatus(401);

    expect(DB::table('products')->count())->toBe(0);
});

test('sec_3_without_csrf_returns_419', function (string $method, string $suffix) {
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);
    [$product] = Catalog::products($this->supplierId, $this->category, 1);
    $before = Products::snapshot();

    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $this->supplier)
        ->{$method.'Json'}(Products::BASE.str_replace('{id}', (string) $product, $suffix), $this->product, Accounts::SPA)
        ->assertStatus(419)
        ->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Products::snapshot())->toBe($before);
})->with([
    'create' => ['post', ''],
    'edit' => ['patch', '/{id}'],
    'deactivate' => ['post', '/{id}/deactivation'],
]);
