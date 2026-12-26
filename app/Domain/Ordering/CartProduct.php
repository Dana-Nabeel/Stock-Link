<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** What the cart needs to know about a product: its current price (two decimals, as a string) and stock. */
final readonly class CartProduct
{
    public function __construct(
        public int $id,
        public string $price,
        public int $stock,
    ) {}
}
