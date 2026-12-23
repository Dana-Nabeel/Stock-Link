<?php

/*
 * NFR-4: Arabic and English carry the same message keys, on the server (lang/) and in the screens (resources/js/lang/).
 */

/** @return list<string> dotted keys of a nested array */
function messageKeys(array $messages, string $prefix = ''): array
{
    $keys = [];
    foreach ($messages as $key => $value) {
        $keys = is_array($value)
            ? [...$keys, ...messageKeys($value, $prefix.$key.'.')]
            : [...$keys, $prefix.$key];
    }
    sort($keys);

    return $keys;
}

test('sec_13_server_messages_have_both_languages', function (string $file) {
    $arabic = require dirname(__DIR__, 3)."/lang/ar/{$file}.php";
    $english = require dirname(__DIR__, 3)."/lang/en/{$file}.php";

    expect(messageKeys($arabic))->toBe(messageKeys($english));
})->with(['errors', 'identity']);

test('sec_13_screen_messages_have_both_languages', function () {
    $read = fn (string $language) => json_decode(
        file_get_contents(dirname(__DIR__, 3)."/resources/js/lang/{$language}.json"),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    expect(messageKeys($read('ar')))->toBe(messageKeys($read('en')));
});

test('sec_13_story_13_error_codes_have_messages', function () {
    $errors = require dirname(__DIR__, 3).'/lang/en/errors.php';

    expect(array_keys($errors))->toContain('ValidationFailed', 'LinkExpired', 'RateLimited', 'CsrfTokenMismatch');
});
