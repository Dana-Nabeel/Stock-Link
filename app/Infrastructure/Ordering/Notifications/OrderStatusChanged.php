<?php

namespace App\Infrastructure\Ordering\Notifications;

use App\Domain\Ordering\StatusChange;
use App\Infrastructure\Notifications\UserNotification;

/** AC 7.2–7.4, 7.7, 7.13: one row of type order.status_changed plus one broadcast on the user's channel. */
final class OrderStatusChanged extends UserNotification
{
    public const string TYPE = 'order.status_changed';

    public function __construct(public readonly int $orderId, public readonly string $reference, public readonly StatusChange $change) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array<string, string|int> `reason_code` and `reason` only when the change has them */
    public function toArray(object $notifiable): array
    {
        return array_filter([
            'reference' => $this->reference,
            'order_id' => $this->orderId,
            'status' => $this->change->to->value,
            'reason_code' => $this->change->reasonCode?->value,
            'reason' => $this->change->reasonText,
        ], fn (string|int|null $value) => $value !== null);
    }
}
