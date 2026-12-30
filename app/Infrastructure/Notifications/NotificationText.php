<?php

namespace App\Infrastructure\Notifications;

use Illuminate\Contracts\Translation\Translator;

/**
 * Domain invariant 28: a notification's text comes from its `type` and `data` in the reader's language. The screens
 * write the same texts for live alerts (resources/js/lang, `notifications`).
 */
final readonly class NotificationText
{
    public function __construct(private Translator $translator) {}

    /** @param  array<string, mixed>  $data */
    public function of(string $type, array $data): string
    {
        // An order cancelled by a deactivation says whose account it was, so its text follows the reason (Story 11).
        $key = $type === 'order.cancelled_account_deactivated'
            ? 'notifications.cancellations.'.($data['reason_code'] ?? '')
            : 'notifications.texts.'.$type.(isset($data['status']) ? '.'.$data['status'] : '');
        $text = $this->translator->get($key, ['reference' => $data['reference'] ?? '', 'reason' => $data['reason'] ?? '']);

        return is_string($text) && $text !== $key ? $text : (string) $this->translator->get('notifications.texts.other');
    }
}
