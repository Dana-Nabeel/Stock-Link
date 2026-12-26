<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** One product in a store's cart with its quantity. */
final readonly class CartLine
{
    public function __construct(
        public int $id,
        public int $productId,
        public int $quantity,
    ) {}
}
