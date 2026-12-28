<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use DateTimeImmutable;

/** One entry of an order's timeline: the new status, who caused it (null for the system), when and why. */
final readonly class StatusChange
{
    public function __construct(
        public OrderStatus $to,
        public ?int $actorId,
        public DateTimeImmutable $at,
        public ?ReasonCode $reasonCode = null,
        public ?string $reasonText = null,
    ) {}
}
