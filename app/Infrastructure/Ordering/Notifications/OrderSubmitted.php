<?php

namespace App\Infrastructure\Ordering\Notifications;

use App\Infrastructure\Notifications\UserNotification;

/** AC 6.3: one row of type order.submitted plus one broadcast on the supplier's channel. */
final class OrderSubmitted extends UserNotification
{
    public const string TYPE = 'order.submitted';

    public function __construct(public readonly int $orderId, public readonly string $reference) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{reference: string, order_id: int} */
    public function toArray(object $notifiable): array
    {
        return ['reference' => $this->reference, 'order_id' => $this->orderId];
    }
}
