<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** A line of a new order: its price is frozen here (AC 6.2). */
final readonly class NewOrderLine
{
    public function __construct(
        public int $productId,
        public int $quantity,
        public string $unitPrice,
        public string $subtotal,
    ) {}
}
