<?php

namespace App\Infrastructure\Ordering\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/** AC 6.3: one row of type order.submitted plus one broadcast on the supplier's channel. */
final class OrderSubmitted extends Notification
{
    public const string TYPE = 'order.submitted';

    public function __construct(public readonly int $orderId, public readonly string $reference) {}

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

    /** @return array{reference: string, order_id: int} */
    public function toArray(object $notifiable): array
    {
        return ['reference' => $this->reference, 'order_id' => $this->orderId];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
