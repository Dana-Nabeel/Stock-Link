<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Email;
use App\Domain\Identity\LoginAttempts;
use App\Domain\Identity\Ports\LoginAttemptRepository;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseLoginAttemptRepository implements LoginAttemptRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function lockFor(Email $email): LoginAttempts
    {
        // The row must exist before it can be locked; a parallel insert waits on the primary key, then does nothing.
        $this->db->insert('INSERT INTO login_attempts (email, failed_count) VALUES (?, 0) ON CONFLICT (email) DO NOTHING', [$email->value]);
        $row = $this->db->table('login_attempts')->where('email', $email->value)->lockForUpdate()->first();

        return new LoginAttempts(
            (int) ($row->failed_count ?? 0),
            ($row->locked_until ?? null) === null ? null : new DateTimeImmutable($row->locked_until, new DateTimeZone('UTC')),
        );
    }

    public function save(Email $email, LoginAttempts $attempts): void
    {
        if ($attempts->failedCount === 0 && $attempts->lockedUntil === null) {
            $this->db->table('login_attempts')->where('email', $email->value)->delete();

            return;
        }

        $this->db->table('login_attempts')->where('email', $email->value)->update([
            'failed_count' => $attempts->failedCount,
            'locked_until' => $attempts->lockedUntil?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ]);
    }
}
