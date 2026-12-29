<?php

namespace App\Infrastructure\Notifications;

use App\Domain\Notifications\Ports\NotificationRepository;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

final readonly class DatabaseNotificationRepository implements NotificationRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function markRead(int $userId, string $notificationId, DateTimeImmutable $at): bool
    {
        // PostgreSQL refuses to compare a uuid column with other text.
        if (! Str::isUuid($notificationId)) {
            return false;
        }
        $marked = $this->ofUser($userId)->where('id', $notificationId)->whereNull('read_at')
            ->update(['read_at' => $at, 'updated_at' => $at]);

        return $marked === 1 || $this->ofUser($userId)->where('id', $notificationId)->exists();
    }

    public function unreadCount(int $userId): int
    {
        return $this->ofUser($userId)->whereNull('read_at')->count();
    }

    private function ofUser(int $userId): Builder
    {
        return $this->db->table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $userId);
    }
}
