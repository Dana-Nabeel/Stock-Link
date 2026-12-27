<?php

use App\Domain\Ordering\CartSummary;

test('ac_5_1_a_price_with_one_decimal_counts_as_two', function () {
    $summary = CartSummary::of([[
        'supplier_id' => 7,
        'business_name' => 'Al-Majd Distribution',
        'id' => 1,
        'product_id' => 11,
        'name' => 'Rice 5 kg',
        'unit' => 'bag',
        'price' => '12.5',
        'quantity' => 2,
    ]]);

    expect($summary['groups'][0]['lines'][0]['subtotal'])->toBe('25.00')
        ->and($summary['groups'][0]['subtotal'])->toBe('25.00')
        ->and($summary['total'])->toBe('25.00');
});
