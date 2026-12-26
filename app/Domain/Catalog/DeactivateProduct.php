<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 3.5 and 3.6: the supplier deactivates one of its products; deactivating it again changes nothing. */
final readonly class DeactivateProduct
{
    public function __construct(
        private ProductRepository $products,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, ProductError> */
    public function __invoke(int $supplierUserId, int $productId): Result
    {
        return $this->unitOfWork->run(function () use ($supplierUserId, $productId): Result {
            $product = $this->products->findOwned($supplierUserId, $productId);
            if ($product === null) {
                return Result::fail(ProductError::NotFound);
            }
            if ($product->isActive) {
                $this->products->deactivate($productId);
            }

            return Result::ok(null);
        });
    }
}
