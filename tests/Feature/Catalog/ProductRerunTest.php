<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Catalog;
use Tests\Support\Products;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

/*
 * AC 1.10, 12.3 and 12.4 ran on test-only routes before Story 3 (Story 1 and Story 12 records in progress.md). These
 * run the same criteria on the real supplier product routes.
 */
beforeEach(function () {
    $this->supplier = Reviews::memberSession('supplier');
    $this->supplierId = Products::userId('supplier-member@stocklink.test');
    [$this->adminId, $this->admin] = Reviews::adminSession();
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
});

test('ac_1_10_on_the_product_routes', function () {
    $store = Reviews::memberSession('store');

    Reviews::post($store, Products::BASE, ['name' => 'Rice', 'category_id' => $this->category, 'unit' => 'carton', 'price' => '12.50', 'stock_quantity' => 40])
        ->assertStatus(403)
        ->assertJsonPath('code', 'Forbidden');

    expect(DB::table('products')->count())->toBe(0);
});

test('ac_12_3_on_the_supplier_product_list', function () {
    $products = Catalog::products($this->supplierId, $this->category, 3);

    Products::patch($this->admin, "/api/admin/categories/{$this->category}", ['name_ar' => 'أغذية', 'name_en' => 'Food'])->assertOk();

    $items = Reviews::get($this->supplier, Products::BASE)->json('items');
    expect(array_column($items, 'id'))->toBe(array_reverse($products))
        ->and(array_unique(array_column($items, 'category_id')))->toBe([$this->category])
        ->and(array_unique(array_column($items, 'category_name_ar')))->toBe(['أغذية'])
        ->and(array_unique(array_column($items, 'category_name_en')))->toBe(['Food']);
});

test('ac_12_4_on_the_product_edit', function () {
    [$product] = Catalog::products($this->supplierId, $this->category, 1);

    Reviews::post($this->admin, "/api/admin/categories/{$this->category}/deactivation")->assertOk();

    Products::patch($this->supplier, Products::BASE."/{$product}", ['price' => '15.00', 'category_id' => $this->category])
        ->assertOk()
        ->assertJsonPath('code', 'ProductUpdated');
    $row = DB::table('products')->find($product);
    expect($row->price)->toBe('15.00')->and((int) $row->category_id)->toBe($this->category);

    Reviews::post($this->supplier, Products::BASE, ['name' => 'Rice', 'category_id' => $this->category, 'unit' => 'carton', 'price' => '12.50', 'stock_quantity' => 40])
        ->assertStatus(422)
        ->assertJsonPath('details.errors', fn (array $errors) => array_keys($errors) === ['category_id']);
});
