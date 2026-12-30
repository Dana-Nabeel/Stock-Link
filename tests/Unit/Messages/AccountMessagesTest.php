<?php

use App\Domain\Identity\AccountError;
use App\Domain\Ordering\ReasonCode;

/*
 * NFR-4 for Story 11: every answer has both languages, and the notice of a cancelled order says whose account was
 * deactivated, with the same text in the list (lang/) and in the live alert (resources/js/lang/).
 */
test('sec_11_account_messages_have_both_languages', function (string $language) {
    $root = dirname(__DIR__, 3);
    $errors = require "{$root}/lang/{$language}/errors.php";
    $identity = require "{$root}/lang/{$language}/identity.php";

    foreach (AccountError::cases() as $code) {
        expect($errors)->toHaveKey($code->value);
    }
    expect($identity)->toHaveKeys(['AccountDeactivated', 'AccountReactivated', 'AccountNotApproved']);
})->with(['ar', 'en']);

test('sec_11_cancellation_texts_are_equal_in_the_list_and_the_live_alert', function (string $language) {
    $root = dirname(__DIR__, 3);
    $server = (require "{$root}/lang/{$language}/notifications.php")['cancellations'];
    $screen = json_decode(file_get_contents("{$root}/resources/js/lang/{$language}.json"), true, flags: JSON_THROW_ON_ERROR);

    expect(array_keys($server))->toBe([ReasonCode::SupplierDeactivated->value, ReasonCode::StoreDeactivated->value])
        ->and(count(array_unique($server)))->toBe(2);
    foreach ($server as $text) {
        expect($text)->toContain(':reference');
    }

    // The screens write a value as {name}, the server as :name.
    expect(array_map(fn (string $text) => preg_replace('/\{(\w+)\}/', ':$1', $text), $screen['notifications']['cancellations']))->toBe($server);
})->with(['ar', 'en']);
