<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** The result a key keeps: its orders, and whether this answer repeats an earlier one (AC 6.5). */
final readonly class Submission
{
    /** @param  list<PlacedOrder>  $orders */
    public function __construct(
        public string $noteHash,
        public array $orders,
        public bool $replayed,
    ) {}
}
