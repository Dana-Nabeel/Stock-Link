<?php

namespace App\Infrastructure\Ordering\Notifications;

use App\Domain\Ordering\StatusChange;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/** AC 7.2–7.4, 7.7, 7.13: one row of type order.status_changed plus one broadcast on the user's channel. */
final class OrderStatusChanged extends Notification
{
    public const string TYPE = 'order.status_changed';

    public function __construct(public readonly int $orderId, public readonly string $reference, public readonly StatusChange $change) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function databaseType(object $notifiable): string
    {
        return self::TYPE;
    }

    public function broadcastType(): string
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

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
