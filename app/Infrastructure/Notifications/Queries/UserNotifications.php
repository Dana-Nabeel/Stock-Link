<?php

namespace App\Infrastructure\Notifications\Queries;

use App\Infrastructure\Notifications\NotificationText;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * One user's notifications (AC 9.1, 9.4, 9.5): newest first, 50 a page, with the text in the request language and the
 * order or registration they open. Another user's notification is null, like one that does not exist (AC 9.3).
 */
final readonly class UserNotifications
{
    public const int PER_PAGE = 50;

    private const array COLUMNS = ['id', 'type', 'data', 'read_at', 'created_at'];

    public function __construct(private ConnectionInterface $db, private NotificationText $text) {}

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public function page(int $userId, int $page): array
    {
        $items = $page < 1 ? [] : $this->ofUser($userId)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->forPage($page, self::PER_PAGE)
            ->get(self::COLUMNS)
            ->map($this->item(...))
            ->all();

        return ['items' => array_values($items), 'total' => $this->ofUser($userId)->count()];
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, string $id): ?array
    {
        $row = Str::isUuid($id) ? $this->ofUser($userId)->where('id', $id)->first(self::COLUMNS) : null;

        return $row === null ? null : $this->item($row);
    }

    private function ofUser(int $userId): Builder
    {
        return $this->db->table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $userId);
    }

    /** @return array<string, mixed> */
    private function item(object $row): array
    {
        $data = (array) json_decode($row->data, true);

        return [
            'id' => $row->id,
            'type' => $row->type,
            'text' => $this->text->of($row->type, $data),
            'status' => $data['status'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'registration_id' => $data['user_id'] ?? null,
            'is_read' => $row->read_at !== null,
            'created_at' => (new \DateTimeImmutable($row->created_at, new \DateTimeZone('UTC')))->format(DATE_ATOM),
        ];
    }
}
