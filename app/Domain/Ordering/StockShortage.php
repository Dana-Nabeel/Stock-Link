<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** A product of an order whose stock does not cover the ordered quantity (AC 7.10). */
final readonly class StockShortage
{
    public function __construct(
        public int $productId,
        public string $name,
        public int $stock,
        public int $quantity,
    ) {}
}
