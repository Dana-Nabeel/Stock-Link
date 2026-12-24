<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\EmailLinkPurpose;
use App\Domain\Identity\Ports\EmailLinkRepository;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseEmailLinkRepository implements EmailLinkRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function issue(int $userId, EmailLinkPurpose $purpose, string $tokenHash, DateTimeImmutable $sentAt, DateTimeImmutable $expiresAt): void
    {
        $this->db->table('email_links')
            ->where('user_id', $userId)
            ->where('purpose', $purpose->value)
            ->whereNull('used_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => $sentAt]);

        $this->db->table('email_links')->insert([
            'user_id' => $userId,
            'purpose' => $purpose->value,
            'token_hash' => $tokenHash,
            'sent_at' => $sentAt,
            'expires_at' => $expiresAt,
        ]);
    }

    public function consume(string $tokenHash, EmailLinkPurpose $purpose, DateTimeImmutable $now): ?int
    {
        // One guarded update: a second request blocks on the row and then matches nothing (AC 13.10).
        $row = $this->db->selectOne(
            'UPDATE email_links SET used_at = ?
              WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND revoked_at IS NULL AND expires_at > ?
          RETURNING user_id',
            [$now->format('Y-m-d H:i:s'), $tokenHash, $purpose->value, $now->format('Y-m-d H:i:s')],
        );

        return $row === null ? null : (int) $row->user_id;
    }
}
