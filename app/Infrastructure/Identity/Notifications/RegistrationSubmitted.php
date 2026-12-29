<?php

namespace App\Infrastructure\Identity\Notifications;

use App\Infrastructure\Notifications\UserNotification;

/** Spec 4.0 "Notification": one row of type registration.submitted plus one broadcast on the admin's channel. */
final class RegistrationSubmitted extends UserNotification
{
    public const string TYPE = 'registration.submitted';

    public function __construct(public readonly int $applicantUserId) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{user_id: int} */
    public function toArray(object $notifiable): array
    {
        return ['user_id' => $this->applicantUserId];
    }
}
