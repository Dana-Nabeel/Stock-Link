<?php

use App\Domain\Catalog\CreateProduct;
use App\Domain\Catalog\ProductFields;

/** A valid product form; each case changes one field. */
function productForm(array $overrides = []): array
{
    return array_merge([
        'name' => 'Rice 5 kg',
        'category_id' => 3,
        'unit' => 'bag',
        'price' => '12.50',
        'stock_quantity' => 40,
    ], $overrides);
}

test('sec_3_an_empty_category_or_stock_is_blank', function () {
    [, $errors] = ProductFields::check(productForm(['category_id' => '', 'stock_quantity' => '']));

    expect($errors)->toBe(['category_id' => 'blank', 'stock_quantity' => 'blank']);
});

test('sec_3_a_rejected_field_comes_back_empty', function (array $overrides, string $field, string $reason, int|string $empty) {
    [$fields, $errors] = ProductFields::check(productForm($overrides));

    expect($errors)->toBe([$field => $reason])
        ->and($fields[$field])->toBe($empty);
})->with([
    'blank category' => [['category_id' => ''], 'category_id', 'blank', 0],
    'category zero' => [['category_id' => '0'], 'category_id', 'unavailable', 0],
    'negative category' => [['category_id' => -4], 'category_id', 'unavailable', 0],
    'missing price' => [['price' => null], 'price', 'blank', ''],
    'malformed price' => [['price' => 'abc'], 'price', 'invalid', ''],
    'negative price' => [['price' => '-5'], 'price', 'not_positive', ''],
    'blank stock' => [['stock_quantity' => ''], 'stock_quantity', 'blank', 0],
    'negative stock' => [['stock_quantity' => '-5'], 'stock_quantity', 'negative', 0],
    'stock above the limit' => [['stock_quantity' => 1_000_001], 'stock_quantity', 'too_large', 0],
]);

test('ac_3_2_errors_follow_the_form_order', function () {
    $ordered = CreateProduct::ordered(['stock_quantity' => 'negative', 'unit' => 'blank', 'category_id' => 'blank', 'name' => 'blank']);

    expect(array_keys($ordered))->toBe(['name', 'category_id', 'unit', 'stock_quantity']);
});
