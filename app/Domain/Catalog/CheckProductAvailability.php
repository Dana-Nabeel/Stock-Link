<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Shared\Result;

/** AC 3.5 and 5.4: a product can go in a cart only while it is active and its supplier approved and active. */
final readonly class CheckProductAvailability
{
    public function __construct(private ProductRepository $products) {}

    /** @return Result<null, ProductError> */
    public function __invoke(int $productId): Result
    {
        return $this->products->isAvailable($productId)
            ? Result::ok(null)
            : Result::fail(ProductError::ProductUnavailable);
    }
}
