<?php

use App\Domain\Notifications\MarkAsRead;
use App\Domain\Notifications\NotificationError;
use App\Domain\Notifications\Ports\NotificationRepository;
use App\Domain\Shared\Ports\Clock;

/* AC 9.2 and 9.3 without a database: who may mark a notification, when it is marked, and what is counted after. */
final class ReadTestRepository implements NotificationRepository
{
    /** @var array<string, array{int, ?DateTimeImmutable}> id => [owner, read at] */
    public array $rows = [];

    public function markRead(int $userId, string $notificationId, DateTimeImmutable $at): bool
    {
        if (($this->rows[$notificationId][0] ?? null) !== $userId) {
            return false;
        }
        $this->rows[$notificationId][1] ??= $at;

        return true;
    }

    public function unreadCount(int $userId): int
    {
        return count(array_filter($this->rows, fn (array $row) => $row[0] === $userId && $row[1] === null));
    }
}

beforeEach(function () {
    $this->notifications = new ReadTestRepository;
    $this->notifications->rows = ['a' => [1, null], 'b' => [1, null], 'c' => [2, null]];
    $this->now = new DateTimeImmutable('2026-12-28 10:00:00');
    $clock = new class($this->now) implements Clock
    {
        public function __construct(private readonly DateTimeImmutable $now) {}

        public function now(): DateTimeImmutable
        {
            return $this->now;
        }
    };
    $this->mark = new MarkAsRead($this->notifications, $clock);
});

test('ac_9_2_marking_twice_counts_once', function () {
    foreach ([1, 2] as $time) {
        $result = ($this->mark)(1, 'a');

        expect($result->ok)->toBeTrue()->and($result->value)->toBe(1);
    }
    expect($this->notifications->rows['a'][1])->toBe($this->now);
});

test('ac_9_3_only_the_owner_marks_it', function (string $id) {
    $result = ($this->mark)(1, $id);

    expect($result->ok)->toBeFalse()
        ->and($result->error)->toBe(NotificationError::NotFound)
        ->and($this->notifications->rows['c'][1])->toBeNull();
})->with(['c', 'missing']);
