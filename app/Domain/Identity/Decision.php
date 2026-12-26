<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use DateTimeImmutable;

/** An administrator's decision on a pending registration (domain invariants 8 and 9). */
final readonly class Decision
{
    public const int REASON_MAX = 500;

    public function __construct(
        public ApprovalStatus $status,
        public int $decidedBy,
        public DateTimeImmutable $decidedAt,
        public ?string $reason,
    ) {}
}
