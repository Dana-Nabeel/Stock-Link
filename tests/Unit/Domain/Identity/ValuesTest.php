<?php

use App\Domain\Identity\Email;
use App\Domain\Shared\Text;

test('ac_13_17_email_is_trimmed_and_lower_cased', function () {
    expect(Email::fromInput(" Shop@X.com \u{200B}")?->value)->toBe('shop@x.com');
});

test('ac_13_17_invalid_email_is_rejected', function (string $input) {
    expect(Email::fromInput($input))->toBeNull();
})->with(['', '   ', 'not-an-email', 'a@', '@b.com', str_repeat('a', 250).'@x.com']);

test('ac_13_18_blank_means_whitespace_zero_width_or_tatweel', function (string $input) {
    expect(Text::isBlank($input))->toBeTrue();
})->with(['', '   ', "\u{00A0}\u{2003}", "\u{200B}\u{200C}\u{200D}\u{FEFF}", "\u{0640}\u{0640}", " \u{0640}\t\n"]);

test('ac_13_18_text_with_content_is_not_blank', function () {
    expect(Text::isBlank(" \u{0640}متجر "))->toBeFalse();
});

test('ac_13_18_stored_text_is_trimmed_the_same_way', function () {
    expect(Text::clean("\u{200B} متجر النور \u{0640} "))->toBe('متجر النور');
});

test('ac_13_18_length_counts_characters_not_bytes', function () {
    expect(Text::length('متجر'))->toBe(4);
});
