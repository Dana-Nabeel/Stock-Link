<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 5.7: the store owner removes one line; the totals are worked out again when the cart is read. */
final readonly class RemoveCartLine
{
    public function __construct(
        private CartRepository $cart,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, CartError> */
    public function __invoke(int $storeUserId, int $lineId): Result
    {
        return $this->unitOfWork->run(function () use ($storeUserId, $lineId): Result {
            $line = $this->cart->findLine($this->cart->lockStore($storeUserId), $lineId);
            if ($line === null) {
                return Result::fail(CartError::NotFound);
            }

            $this->cart->remove($line->id);

            return Result::ok(null);
        });
    }
}
