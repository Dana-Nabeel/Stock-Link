<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Catalog\CheckProductAvailability;
use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 5.6: the store owner sets a line's quantity, within the product's current stock. */
final readonly class ChangeCartLine
{
    public function __construct(
        private CartRepository $cart,
        private CheckProductAvailability $availability,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, CartError> */
    public function __invoke(int $storeUserId, int $lineId, mixed $quantity): Result
    {
        $reason = Quantity::reason($quantity);
        if ($reason !== null || ! is_int($quantity)) {
            return Result::fail(CartError::ValidationFailed, ['errors' => ['quantity' => $reason ?? 'invalid']]);
        }

        return $this->unitOfWork->run(function () use ($storeUserId, $lineId, $quantity): Result {
            $line = $this->cart->findLine($this->cart->lockStore($storeUserId), $lineId);
            if ($line === null) {
                return Result::fail(CartError::NotFound);
            }
            $product = $this->cart->product($line->productId);
            if ($product === null || ! ($this->availability)($line->productId)->ok) {
                return Result::fail(CartError::ProductUnavailable);
            }
            if ($quantity > $product->stock) {
                return Result::fail(CartError::InsufficientStock, ['stock' => $product->stock, 'in_cart' => $line->quantity]);
            }

            $this->cart->setQuantity($line->id, $quantity);

            return Result::ok(null);
        });
    }
}
