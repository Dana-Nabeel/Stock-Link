<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

/** Spec 4.0 codes of Story 9. */
enum NotificationError: string
{
    case NotFound = 'NotFound';
}
