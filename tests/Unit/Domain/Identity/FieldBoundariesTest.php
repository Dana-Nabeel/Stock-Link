<?php

use App\Domain\Identity\ApplicationRules;
use App\Domain\Identity\Email;
use App\Domain\Shared\Text;

test('ac_13_17_an_email_of_254_characters_is_accepted', function () {
    $address = str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 56).'.test';

    expect(strlen($address))->toBe(254)
        ->and(Email::fromInput($address)?->value)->toBe($address);
});

test('sec_13_limits_are_inclusive', function () {
    $eight = str_repeat('p', 8);

    $errors = ApplicationRules::check(
        str_repeat('n', 120),
        $eight,
        $eight,
        str_repeat('b', 150),
        str_repeat('7', 50),
        str_repeat('5', 20),
        licenseRequired: true,
    );

    expect($errors)->toBe([]);
});

test('ac_13_18_invalid_utf8_is_cleaned_to_empty_text', function () {
    expect(Text::clean("\xC3\x28"))->toBe('');
});
