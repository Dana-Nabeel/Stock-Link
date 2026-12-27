<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** One supplier's part of a submitted cart. */
final readonly class NewOrder
{
    /** @param  list<NewOrderLine>  $lines */
    public function __construct(
        public int $supplierId,
        public string $reference,
        public string $total,
        public array $lines,
    ) {}
}
