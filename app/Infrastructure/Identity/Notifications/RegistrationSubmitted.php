<?php

namespace App\Infrastructure\Identity\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/** Spec 4.0 "Notification": one row of type registration.submitted plus one broadcast on the admin's channel. */
final class RegistrationSubmitted extends Notification
{
    public const string TYPE = 'registration.submitted';

    public function __construct(public readonly int $applicantUserId) {}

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

    /** @return array{user_id: int} */
    public function toArray(object $notifiable): array
    {
        return ['user_id' => $this->applicantUserId];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
