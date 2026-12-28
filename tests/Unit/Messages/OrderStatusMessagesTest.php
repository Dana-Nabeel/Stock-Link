<?php

use App\Domain\Ordering\OrderStatusError;

/* NFR-4 for Story 7: every status error code, answer and field has an Arabic and an English message. */
test('sec_7_status_messages_have_both_languages', function (string $language) {
    $errors = require dirname(__DIR__, 3)."/lang/{$language}/errors.php";
    $ordering = require dirname(__DIR__, 3)."/lang/{$language}/ordering.php";

    foreach (OrderStatusError::cases() as $code) {
        expect($errors)->toHaveKey($code->value);
    }
    expect($ordering)->toHaveKeys(['OrderConfirmed', 'OrderReady', 'OrderCompleted', 'OrderRejected'])
        ->and(array_keys($ordering['status_fields']))->toBe(['reason']);
})->with(['ar', 'en']);
