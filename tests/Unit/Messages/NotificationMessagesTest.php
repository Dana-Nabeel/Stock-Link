<?php

use App\Domain\Notifications\NotificationError;
use App\Domain\Ordering\OrderStatus;
use App\Infrastructure\Identity\Notifications\RegistrationSubmitted;
use App\Infrastructure\Ordering\Notifications\OrderStatusChanged;
use App\Infrastructure\Ordering\Notifications\OrderSubmitted;

/* NFR-4 for Story 9: every notification type has a text in both languages, the same in the list and in the live alert. */

/** @return array<string, string> dotted key => text */
function noticeTexts(array $messages, string $prefix = ''): array
{
    $texts = [];
    foreach ($messages as $key => $value) {
        $texts += is_array($value) ? noticeTexts($value, $prefix.$key.'.') : [$prefix.$key => $value];
    }

    return $texts;
}

test('sec_9_notification_texts_have_both_languages', function (string $language) {
    $root = dirname(__DIR__, 3);
    $server = require "{$root}/lang/{$language}/notifications.php";
    $screen = json_decode(file_get_contents("{$root}/resources/js/lang/{$language}.json"), true, flags: JSON_THROW_ON_ERROR);
    $texts = noticeTexts($server['texts']);

    $statuses = array_filter(OrderStatus::cases(), fn (OrderStatus $status) => $status !== OrderStatus::Pending);
    expect(array_keys($texts))->toEqualCanonicalizing([
        OrderSubmitted::TYPE,
        ...array_values(array_map(fn (OrderStatus $status) => OrderStatusChanged::TYPE.'.'.$status->value, $statuses)),
        RegistrationSubmitted::TYPE,
        'other',
    ])
        ->and($server)->toHaveKey('NotificationRead')
        ->and(require "{$root}/lang/{$language}/errors.php")->toHaveKey(NotificationError::NotFound->value);

    // The screens write a value as {name}, the server as :name.
    expect(array_map(fn (string $text) => preg_replace('/\{(\w+)\}/', ':$1', $text), noticeTexts($screen['notifications']['texts'])))->toBe($texts);
})->with(['ar', 'en']);
