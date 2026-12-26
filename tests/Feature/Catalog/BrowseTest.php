<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Browse;
use Tests\Support\Catalog;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->store = Reviews::memberSession('store');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
});

test('ac_4_1', function () {
    [, $majd] = Browse::supplier('شركة المجد للتوزيع');
    [, $rayyan] = Browse::supplier('مخازن الريان');
    Browse::supplier('مورد قيد المراجعة', 'pending');
    Browse::supplier('مورد موقوف', 'approved', 'suspended');

    Reviews::get($this->store, Browse::DIRECTORY)
        ->assertOk()
        ->assertExactJson([
            'items' => [
                ['id' => $majd, 'business_name' => 'شركة المجد للتوزيع'],
                ['id' => $rayyan, 'business_name' => 'مخازن الريان'],
            ],
            'total' => 2,
        ]);
});

test('ac_4_2', function () {
    [, $supplier] = Browse::supplier('شركة المجد للتوزيع');
    $ids = [];
    foreach (['Sugar', 'Apple juice', 'Rice', 'Apple juice', 'Olive oil'] as $name) {
        $ids[$name][] = Browse::product($supplier, $this->category, $name);
    }
    Browse::product($supplier, $this->category, 'Bread', false);
    Browse::product($supplier, $this->category, 'Zaatar', false);

    $response = Reviews::get($this->store, Browse::catalog($supplier))->assertOk();

    expect($response->json('total'))->toBe(5)
        ->and($response->json('supplier'))->toBe(['id' => $supplier, 'business_name' => 'شركة المجد للتوزيع'])
        ->and(array_column($response->json('items'), 'id'))
        ->toBe([$ids['Apple juice'][0], $ids['Apple juice'][1], $ids['Olive oil'][0], $ids['Rice'][0], $ids['Sugar'][0]])
        ->and($response->json('items.0'))->toBe([
            'id' => $ids['Apple juice'][0],
            'name' => 'Apple juice',
            'category_name_ar' => 'مواد غذائية',
            'category_name_en' => 'Groceries',
            'unit' => 'carton',
            'price' => '12.50',
        ]);
});

test('ac_4_3', function (string $approval, string $status) {
    [, $supplier] = Browse::supplier('مورد', $approval, $status);
    Browse::product($supplier, $this->category, 'Rice');

    Reviews::get($this->store, Browse::catalog($supplier))
        ->assertStatus(404)
        ->assertJsonPath('code', 'NotFound');
})->with([
    'pending' => ['pending', 'active'],
    'rejected' => ['rejected', 'active'],
    'suspended' => ['approved', 'suspended'],
]);

test('ac_4_3_an_unknown_or_malformed_id_is_not_found', function (string $id) {
    Reviews::get($this->store, Browse::DIRECTORY."/{$id}/products")
        ->assertStatus(404)
        ->assertJsonPath('code', 'NotFound');
})->with(['missing' => ['999999'], 'not a number' => ['abc'], 'fraction' => ['1.5']]);

test('ac_4_4', function () {
    [, $supplier] = Browse::supplier('شركة المجد للتوزيع');
    $ids = array_map(fn (int $i) => Browse::product($supplier, $this->category, sprintf('Product %03d', $i)), range(1, 120));

    $first = Reviews::get($this->store, Browse::catalog($supplier, '?page=1'))->assertOk();
    $third = Reviews::get($this->store, Browse::catalog($supplier, '?page=3'))->assertOk();

    expect($first->json('items'))->toHaveCount(50)
        ->and($first->json('total'))->toBe(120)
        ->and(array_column($first->json('items'), 'id'))->toBe(array_slice($ids, 0, 50))
        ->and(array_column($third->json('items'), 'id'))->toBe(array_slice($ids, 100, 20))
        ->and($third->json('total'))->toBe(120);
});
