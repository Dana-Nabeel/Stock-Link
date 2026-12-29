<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Domain\Notifications\Ports\NotificationRepository;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Result;

/** AC 9.2, 9.3: the user marks one of their own notifications as read; doing it again changes nothing. */
final readonly class MarkAsRead
{
    public function __construct(
        private NotificationRepository $notifications,
        private Clock $clock,
    ) {}

    /** @return Result<int, NotificationError> how many of the user's notifications are still unread */
    public function __invoke(int $userId, string $notificationId): Result
    {
        if (! $this->notifications->markRead($userId, $notificationId, $this->clock->now())) {
            return Result::fail(NotificationError::NotFound);
        }

        return Result::ok($this->notifications->unreadCount($userId));
    }
}
