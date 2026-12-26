<?php

use App\Domain\Ordering\CartError;

/* NFR-4 for Story 5: the cart messages exist in Arabic and English, and every cart error code has a message. */
test('sec_5_cart_messages_have_both_languages', function () {
    $arabic = require dirname(__DIR__, 3).'/lang/ar/ordering.php';
    $english = require dirname(__DIR__, 3).'/lang/en/ordering.php';

    expect(array_keys($arabic))->toBe(array_keys($english))
        ->and(array_keys($arabic['fields']))->toBe(['product_id', 'quantity', 'cart'])
        ->and(array_keys($english['fields']))->toBe(['product_id', 'quantity', 'cart']);
});

test('sec_5_cart_error_codes_have_messages', function (string $language) {
    $errors = require dirname(__DIR__, 3)."/lang/{$language}/errors.php";
    $identity = require dirname(__DIR__, 3)."/lang/{$language}/identity.php";

    foreach (CartError::cases() as $code) {
        expect($errors)->toHaveKey($code->value);
    }
    expect($identity['reasons'])->toHaveKeys(['invalid', 'not_positive', 'too_large', 'cart_full']);
})->with(['ar', 'en']);
