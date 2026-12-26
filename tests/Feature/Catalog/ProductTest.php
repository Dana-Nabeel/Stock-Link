<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Catalog;
use Tests\Support\Products;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->supplier = Reviews::memberSession('supplier');
    $this->supplierId = Products::userId('supplier-member@stocklink.test');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
});

function riceCarton(int $category, array $changes = []): array
{
    return array_merge(['name' => 'Rice 5 kg', 'category_id' => $category, 'unit' => 'carton', 'price' => '12.50', 'stock_quantity' => 40], $changes);
}

test('ac_3_1', function () {
    $response = Reviews::post($this->supplier, Products::BASE, riceCarton($this->category));

    $response->assertStatus(201)->assertJsonPath('code', 'ProductCreated');
    $id = $response->json('details.id');
    $row = DB::table('products')->find($id);
    expect((bool) $row->is_active)->toBeTrue()
        ->and((int) $row->supplier_id)->toBe(Products::supplierRow($this->supplierId))
        ->and(Reviews::get($this->supplier, Products::BASE)->assertOk()->json('items'))->toBe([[
            'id' => $id,
            'name' => 'Rice 5 kg',
            'category_id' => $this->category,
            'category_name_ar' => 'مواد غذائية',
            'category_name_en' => 'Groceries',
            'unit' => 'carton',
            'price' => '12.50',
            'stock_quantity' => 40,
            'is_active' => true,
        ]]);
});

test('ac_3_2', function () {
    $response = Reviews::post($this->supplier, Products::BASE, riceCarton($this->category, [
        'name' => '', 'price' => 0, 'stock_quantity' => -1, 'unit' => str_repeat('u', 31),
    ]));

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    $keys = array_keys($response->json('details.errors'));
    sort($keys);
    expect($keys)->toBe(['name', 'price', 'stock_quantity', 'unit'])
        ->and(DB::table('products')->count())->toBe(0);
});

test('ac_3_3_on_create', function (bool $exists) {
    $category = $exists ? Catalog::category('حلويات', 'Sweets', false) : 999999;

    Reviews::post($this->supplier, Products::BASE, riceCarton($category))
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonPath('details.errors', fn (array $errors) => array_keys($errors) === ['category_id']);

    expect(DB::table('products')->count())->toBe(0);
})->with(['inactive category' => [true], 'missing category' => [false]]);

test('ac_3_3_on_change', function (bool $exists) {
    $category = $exists ? Catalog::category('حلويات', 'Sweets', false) : 999999;
    [$product] = Catalog::products($this->supplierId, $this->category, 1);
    $before = Products::snapshot();

    Products::patch($this->supplier, Products::BASE."/{$product}", ['category_id' => $category])
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonPath('details.errors', fn (array $errors) => array_keys($errors) === ['category_id']);

    expect(Products::snapshot())->toBe($before);
})->with(['inactive category' => [true], 'missing category' => [false]]);

test('ac_3_4', function () {
    [$product] = Catalog::products($this->supplierId, $this->category, 1);

    Products::patch($this->supplier, Products::BASE."/{$product}", ['price' => '15.00'])
        ->assertOk()
        ->assertJsonPath('code', 'ProductUpdated');

    $items = Reviews::get($this->supplier, Products::BASE)->json('items');
    expect(array_column($items, 'price', 'id'))->toBe([$product => '15.00']);
});

test('ac_3_5', function () {
    Products::testOnlyRoutes();
    [$product, $kept] = Catalog::products($this->supplierId, $this->category, 2);
    $store = Reviews::memberSession('store');

    Reviews::post($this->supplier, Products::BASE."/{$product}/deactivation")
        ->assertOk()
        ->assertJsonPath('code', 'ProductDeactivated');

    $items = Reviews::get($this->supplier, Products::BASE)->json('items');
    expect(array_column($items, 'is_active', 'id'))->toBe([$kept => true, $product => false])
        ->and(Reviews::get($store, "/api/test-only/store-catalog/{$this->supplierId}")->json('items'))->toBe([$kept]);
    Reviews::post($store, '/api/test-only/cart-lines', ['product_id' => $product])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ProductUnavailable');
    Reviews::post($store, '/api/test-only/cart-lines', ['product_id' => $kept])->assertStatus(201);
});

test('ac_3_6', function () {
    $otherId = Reviews::registration('sales@other.test', 'supplier', 'approved');
    [$product] = Catalog::products($otherId, $this->category, 1);
    $before = Products::snapshot();

    Products::patch($this->supplier, Products::BASE."/{$product}", ['price' => '1.00'])
        ->assertStatus(404)
        ->assertJsonPath('code', 'NotFound');
    Reviews::post($this->supplier, Products::BASE."/{$product}/deactivation")
        ->assertStatus(404)
        ->assertJsonPath('code', 'NotFound');

    expect(Products::snapshot())->toBe($before);
});

test('ac_3_6_an_id_that_is_not_a_whole_number_is_not_found', function () {
    Products::patch($this->supplier, Products::BASE.'/abc', ['price' => '1.00'])->assertStatus(404)->assertJsonPath('code', 'NotFound');
    Reviews::post($this->supplier, Products::BASE.'/1.5/deactivation')->assertStatus(404)->assertJsonPath('code', 'NotFound');
});
