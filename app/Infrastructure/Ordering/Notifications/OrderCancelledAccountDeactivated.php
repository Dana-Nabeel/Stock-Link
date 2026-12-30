<?php

namespace App\Infrastructure\Ordering\Notifications;

use App\Domain\Ordering\ReasonCode;
use App\Infrastructure\Notifications\UserNotification;

/** AC 11.2, 11.3: one row of type order.cancelled_account_deactivated plus one broadcast on the user's channel. */
final class OrderCancelledAccountDeactivated extends UserNotification
{
    public const string TYPE = 'order.cancelled_account_deactivated';

    public function __construct(public readonly int $orderId, public readonly string $reference, public readonly ReasonCode $reason) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{reference: string, order_id: int, reason_code: string} */
    public function toArray(object $notifiable): array
    {
        return ['reference' => $this->reference, 'order_id' => $this->orderId, 'reason_code' => $this->reason->value];
    }
}
