<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\Ports\AccountStatuses;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseAccountStatuses implements AccountStatuses
{
    public function __construct(private ConnectionInterface $db) {}

    /** The WHERE on the status makes the change conditional: of two administrators at once, the second changes nothing. */
    public function change(int $userId, AccountStatus $from, AccountStatus $to, DateTimeImmutable $at): bool
    {
        return $this->db->table('users')
            ->where('id', $userId)
            ->where('status', $from->value)
            ->update(['status' => $to->value, 'updated_at' => $at]) === 1;
    }
}
