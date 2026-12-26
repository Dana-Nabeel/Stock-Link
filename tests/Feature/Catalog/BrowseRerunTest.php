<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Catalog;
use Tests\Support\Products;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

/*
 * AC 12.3 and the catalog part of AC 3.5 ran on a test-only store catalog before Story 4 (progress.md). These run the
 * same criteria on the real store catalog.
 */
beforeEach(function () {
    $this->store = Reviews::memberSession('store');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
});

test('ac_12_3_on_the_store_catalog', function () {
    $products = array_map(fn (string $name) => Browse::product($this->supplier, $this->category, $name), ['Oil', 'Rice', 'Sugar']);
    [, $admin] = Reviews::adminSession();

    Products::patch($admin, "/api/admin/categories/{$this->category}", ['name_ar' => 'أغذية', 'name_en' => 'Food'])->assertOk();

    $items = Reviews::get($this->store, Browse::catalog($this->supplier))->json('items');
    expect(array_column($items, 'id'))->toBe($products)
        ->and(array_unique(array_column($items, 'category_name_ar')))->toBe(['أغذية'])
        ->and(array_unique(array_column($items, 'category_name_en')))->toBe(['Food']);
});

test('ac_3_5_on_the_store_catalog', function () {
    $kept = Browse::product($this->supplier, $this->category, 'Oil');
    $deactivated = Browse::product($this->supplier, $this->category, 'Rice');
    Accounts::forgetRequest();
    $email = DB::table('users')->where('id', $this->supplierUser)->value('email');
    $supplierSession = (string) Accounts::sessionId(Accounts::login($email));

    Reviews::post($supplierSession, Products::BASE."/{$deactivated}/deactivation")->assertOk();

    expect(array_column(Reviews::get($this->store, Browse::catalog($this->supplier))->json('items'), 'id'))->toBe([$kept]);
});
