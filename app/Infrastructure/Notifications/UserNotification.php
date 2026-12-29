<?php

namespace App\Infrastructure\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * Spec 4.0 "Notification": one row with a `type` and language-neutral `data`, and one broadcast of it. Send it with
 * UserNotifier, which stores first and broadcasts after the commit.
 */
abstract class UserNotification extends Notification
{
    abstract public function type(): string;

    /** @return array<string, string|int> */
    abstract public function toArray(object $notifiable): array;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->type();
    }

    public function broadcastType(): string
    {
        return $this->type();
    }

    /** AC 9.6: `data` as stored, with what the notification opens beside it; Laravel adds `id` and `type`. */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        $data = $this->toArray($notifiable);

        return new BroadcastMessage([
            'order_id' => $data['order_id'] ?? null,
            'registration_id' => $data['user_id'] ?? null,
            'data' => $data,
        ]);
    }
}
