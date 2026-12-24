<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use DateTimeImmutable;

/**
 * Consecutive failed logins of one normalised email (domain invariant 4, AC 1.3, 1.7–1.9): five failures lock the
 * email for 15 minutes, failures during a lock change nothing, and a new count starts once the lock has ended.
 */
final readonly class LoginAttempts
{
    public const int MAX_FAILURES = 5;

    public const int LOCK_MINUTES = 15;

    public function __construct(
        public int $failedCount,
        public ?DateTimeImmutable $lockedUntil,
    ) {}

    public static function none(): self
    {
        return new self(0, null);
    }

    public function isLocked(DateTimeImmutable $now): bool
    {
        return $this->lockedUntil !== null && $now < $this->lockedUntil;
    }

    public function afterFailure(DateTimeImmutable $now): self
    {
        if ($this->isLocked($now)) {
            return $this;
        }

        $count = $this->lockedUntil === null ? $this->failedCount + 1 : 1;

        return $count >= self::MAX_FAILURES
            ? new self($count, $now->modify('+'.self::LOCK_MINUTES.' minutes'))
            : new self($count, null);
    }

    public function cleared(): self
    {
        return self::none();
    }
}
