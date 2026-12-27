<?php

use App\Domain\Ordering\SubmitError;

/* NFR-4 for Story 6: every submission error code, field and answer has an Arabic and an English message. */
test('sec_6_submission_messages_have_both_languages', function (string $language) {
    $errors = require dirname(__DIR__, 3)."/lang/{$language}/errors.php";
    $ordering = require dirname(__DIR__, 3)."/lang/{$language}/ordering.php";
    $identity = require dirname(__DIR__, 3)."/lang/{$language}/identity.php";

    foreach (SubmitError::cases() as $code) {
        expect($errors)->toHaveKey($code->value);
    }
    expect($ordering)->toHaveKey('OrdersSubmitted')
        ->and(array_keys($ordering['order_fields']))->toBe(['idempotency_key', 'note'])
        ->and($identity['reasons'])->toHaveKeys(['invalid', 'too_long']);
})->with(['ar', 'en']);
