<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Catalog\CheckProductAvailability;
use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/**
 * AC 5.1–5.5: the store owner adds a product to the cart. The quantity joins the product's line if there is one;
 * the product must be available, the cart's total for it may not pass the stock, and a cart has at most 200 lines.
 * The price is always the product's own, never one from the request.
 */
final readonly class AddToCart
{
    public const int MAX_LINES = 200;

    public function __construct(
        private CartRepository $cart,
        private CheckProductAvailability $availability,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, CartError> */
    public function __invoke(int $storeUserId, mixed $productId, mixed $quantity): Result
    {
        $errors = [];
        if (! is_int($productId) || $productId < 1) {
            $errors['product_id'] = 'invalid';
        }
        $reason = Quantity::reason($quantity);
        if ($reason !== null) {
            $errors['quantity'] = $reason;
        }
        if ($errors !== [] || ! is_int($quantity)) {
            return Result::fail(CartError::ValidationFailed, ['errors' => $errors]);
        }

        return $this->unitOfWork->run(function () use ($storeUserId, $productId, $quantity): Result {
            $storeId = $this->cart->lockStore($storeUserId);
            $product = $this->cart->product($productId);
            if ($product === null || ! ($this->availability)($productId)->ok) {
                return Result::fail(CartError::ProductUnavailable);
            }

            $line = $this->cart->lineFor($storeId, $productId);
            if ($line === null && $this->cart->lineCount($storeId) >= self::MAX_LINES) {
                return Result::fail(CartError::ValidationFailed, ['errors' => ['cart' => 'cart_full']]);
            }
            $inCart = $line === null ? 0 : $line->quantity;
            if ($inCart + $quantity > $product->stock) {
                return Result::fail(CartError::InsufficientStock, ['stock' => $product->stock, 'in_cart' => $inCart]);
            }

            $this->cart->add($storeId, $productId, $quantity, $product->price);

            return Result::ok(null);
        });
    }
}
