<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Ports;

use DateTimeImmutable;

interface NotificationRepository
{
    /**
     * Marks the user's notification as read at that time; one that is already read keeps its first time. False when
     * the user has no such notification.
     */
    public function markRead(int $userId, string $notificationId, DateTimeImmutable $at): bool;

    public function unreadCount(int $userId): int;
}
