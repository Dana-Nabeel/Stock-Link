<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

use App\Domain\Ordering\CartLine;
use App\Domain\Ordering\CartProduct;

/**
 * A store's cart. The store is always the logged-in user's, never a value from the request (threat model 5,
 * "Spoofing"); a line of another store is not found.
 */
interface CartRepository
{
    /**
     * Locks the store's row for the rest of the write, so two changes of one cart run one after the other (domain
     * invariant 31), and returns the store's row id.
     */
    public function lockStore(int $storeUserId): int;

    /** The product's current price and stock, or null when there is no such product. */
    public function product(int $productId): ?CartProduct;

    public function lineFor(int $storeId, int $productId): ?CartLine;

    /** The line when it belongs to that store; otherwise null. */
    public function findLine(int $storeId, int $lineId): ?CartLine;

    public function lineCount(int $storeId): int;

    /** Adds the quantity to the product's line, or creates it, and records the price seen (AC 5.2). */
    public function add(int $storeId, int $productId, int $quantity, string $price): void;

    public function setQuantity(int $lineId, int $quantity): void;

    public function remove(int $lineId): void;
}
