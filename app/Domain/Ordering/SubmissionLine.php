<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** A cart line beside its product as it is now: what the store owner saw, and what the product costs and has. */
final readonly class SubmissionLine
{
    public function __construct(
        public int $id,
        public int $productId,
        public int $supplierId,
        public string $name,
        public int $quantity,
        public string $priceSeen,
        public string $price,
        public int $stock,
        public bool $available,
    ) {}
}
