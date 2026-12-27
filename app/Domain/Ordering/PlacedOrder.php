<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** An order as it was stored, with what its supplier and its store owner are told about it. */
final readonly class PlacedOrder
{
    public function __construct(
        public int $id,
        public int $supplierUserId,
        public string $reference,
        public string $businessName,
        public string $total,
    ) {}
}
