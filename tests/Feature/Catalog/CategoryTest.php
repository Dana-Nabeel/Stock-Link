<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Catalog;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

beforeEach(function () {
    [$this->adminId, $this->admin] = Reviews::adminSession();
    $this->supplier = Reviews::memberSession('supplier');
});

const ADMIN_CATEGORIES = '/api/admin/categories';

test('ac_12_1', function () {
    $response = Reviews::post($this->admin, ADMIN_CATEGORIES, ['name_ar' => 'مواد غذائية', 'name_en' => 'Groceries']);

    $response->assertStatus(201)->assertJsonPath('code', 'CategoryCreated');
    $row = DB::table('categories')->first();
    expect((bool) $row->is_active)->toBeTrue()
        ->and(Reviews::get($this->supplier, '/api/categories')->assertOk()->json('items'))
        ->toBe([['id' => $row->id, 'name_ar' => 'مواد غذائية', 'name_en' => 'Groceries']]);
});

test('ac_12_2', function (string $ar, string $en) {
    Catalog::category('مواد غذائية', 'Groceries');
    $before = Catalog::snapshot();

    Reviews::post($this->admin, ADMIN_CATEGORIES, ['name_ar' => $ar, 'name_en' => $en])
        ->assertStatus(409)
        ->assertJsonPath('code', 'CategoryNameTaken');

    expect(Catalog::snapshot())->toBe($before);
})->with([
    'English " groceries "' => ['خضار', ' groceries '],
    'Arabic "مواد غذائيه"' => ['مواد غذائيه', 'Vegetables'],
]);

test('ac_12_3', function () {
    Catalog::testOnlyRoutes();
    $supplierId = (int) DB::table('users')->where('email', 'supplier-member@stocklink.test')->value('id');
    $category = Catalog::category('مواد غذائية', 'Groceries');
    $products = Catalog::products($supplierId, $category, 3);
    $store = Reviews::memberSession('store');

    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $this->admin)
        ->patchJson(ADMIN_CATEGORIES."/{$category}", ['name_ar' => 'أغذية', 'name_en' => 'Food'], Accounts::SPA)
        ->assertOk()->assertJsonPath('code', 'CategoryRenamed');

    $supplierList = Reviews::get($this->supplier, '/api/test-only/supplier-products')->json('items');
    $catalog = Reviews::get($store, "/api/test-only/catalog/{$supplierId}")->json('items');
    expect(array_column($supplierList, 'id'))->toBe($products)
        ->and(array_unique(array_column($supplierList, 'category_id')))->toBe([$category])
        ->and(array_unique(array_column($supplierList, 'category_name_ar')))->toBe(['أغذية'])
        ->and(array_unique(array_column($supplierList, 'category_name_en')))->toBe(['Food'])
        ->and(array_unique(array_column($catalog, 'category_name_ar')))->toBe(['أغذية'])
        ->and(array_unique(array_column($catalog, 'category_name_en')))->toBe(['Food']);
});

test('ac_12_4', function () {
    Catalog::testOnlyRoutes();
    $supplierId = (int) DB::table('users')->where('email', 'supplier-member@stocklink.test')->value('id');
    $category = Catalog::category('مواد غذائية', 'Groceries');
    $other = Catalog::category('خضار', 'Vegetables');
    $products = Catalog::products($supplierId, $category, 3);

    Reviews::post($this->admin, ADMIN_CATEGORIES."/{$category}/deactivation")
        ->assertOk()->assertJsonPath('code', 'CategoryDeactivated');

    expect(array_column(Reviews::get($this->supplier, '/api/categories')->json('items'), 'id'))->toBe([$other])
        ->and(DB::table('products')->whereIn('id', $products)->pluck('category_id')->unique()->all())->toBe([$category]);

    // "Can still be edited (for example 3.4)": Story 3 reruns this on its real edit endpoint.
    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $this->supplier)
        ->patchJson("/api/test-only/products/{$products[0]}/price", ['price' => '15.00'], Accounts::SPA)
        ->assertOk()->assertJsonPath('changed', 1);
    expect(DB::table('products')->where('id', $products[0])->value('price'))->toBe('15.00');
});

test('ac_12_5', function (string $method, array $body, array $keys) {
    $category = Catalog::category('مواد غذائية', 'Groceries');
    $before = Catalog::snapshot();
    $uri = $method === 'post' ? ADMIN_CATEGORIES : ADMIN_CATEGORIES."/{$category}";

    Accounts::forgetRequest();
    $response = $this->withCredentials()->withCookie(config('session.cookie'), $this->admin)
        ->{$method.'Json'}($uri, $body, Accounts::SPA);

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe($keys)
        ->and(Catalog::snapshot())->toBe($before);
})->with([
    'create, blank Arabic' => ['post', ['name_ar' => '  ', 'name_en' => 'Bakery'], ['name_ar']],
    'create, no English' => ['post', ['name_ar' => 'مخبوزات'], ['name_en']],
    'rename, blank English' => ['patch', ['name_ar' => 'أغذية', 'name_en' => "\u{200B}"], ['name_en']],
    'rename, both blank' => ['patch', ['name_ar' => '', 'name_en' => ''], ['name_ar', 'name_en']],
]);

test('ac_12_6', function (string $role) {
    $member = $role === 'supplier' ? $this->supplier : Reviews::memberSession('store');
    $category = Catalog::category('مواد غذائية', 'Groceries');
    $before = Catalog::snapshot();

    Reviews::post($member, ADMIN_CATEGORIES, ['name_ar' => 'خضار', 'name_en' => 'Vegetables'])
        ->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Reviews::get($member, ADMIN_CATEGORIES)->assertStatus(403);
    Reviews::post($member, ADMIN_CATEGORIES."/{$category}/deactivation")->assertStatus(403);
    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $member)
        ->patchJson(ADMIN_CATEGORIES."/{$category}", ['name_ar' => 'x', 'name_en' => 'y'], Accounts::SPA)
        ->assertStatus(403);

    expect(Catalog::snapshot())->toBe($before);
})->with(['supplier', 'store']);

test('ac_12_4_admin_list_shows_inactive_categories_too', function () {
    $active = Catalog::category('مواد غذائية', 'Groceries');
    $inactive = Catalog::category('خضار', 'Vegetables', active: false);

    expect(Reviews::get($this->admin, ADMIN_CATEGORIES)->assertOk()->json('items'))->toBe([
        ['id' => $active, 'name_ar' => 'مواد غذائية', 'name_en' => 'Groceries', 'is_active' => true],
        ['id' => $inactive, 'name_ar' => 'خضار', 'name_en' => 'Vegetables', 'is_active' => false],
    ]);
});

test('ac_12_4_unknown_category_is_not_found', function () {
    Reviews::post($this->admin, ADMIN_CATEGORIES.'/999999/deactivation')->assertStatus(404)->assertJsonPath('code', 'NotFound');
    Reviews::post($this->admin, ADMIN_CATEGORIES.'/abc/deactivation')->assertStatus(404)->assertJsonPath('code', 'NotFound');
});
