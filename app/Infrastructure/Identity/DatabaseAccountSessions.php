<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Ports\AccountSessions;
use Illuminate\Database\ConnectionInterface;

/** Sessions are stored in the `sessions` table with their user id (domain model, "Session"). */
final readonly class DatabaseAccountSessions implements AccountSessions
{
    public function __construct(private ConnectionInterface $db) {}

    public function deleteAll(int $userId): void
    {
        $this->db->table('sessions')->where('user_id', $userId)->delete();
    }
}
