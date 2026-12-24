<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\EmailLinkPurpose;
use DateTimeImmutable;

interface EmailLinkRepository
{
    /** Stores a new link and revokes the user's older unused links of the same purpose. */
    public function issue(int $userId, EmailLinkPurpose $purpose, string $tokenHash, DateTimeImmutable $sentAt, DateTimeImmutable $expiresAt): void;

    /**
     * Marks the link used if it is unused, not revoked and not expired at $now, in one conditional update.
     * Returns the link's user id, or null when the link cannot be used (domain invariant 8, AC 13.10).
     */
    public function consume(string $tokenHash, EmailLinkPurpose $purpose, DateTimeImmutable $now): ?int;
}
