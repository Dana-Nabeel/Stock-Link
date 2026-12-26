<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Ports;

use App\Domain\Catalog\Product;

/** Products of a supplier; the supplier is the logged-in user's id, never a value from the request (threat model 3). */
interface ProductRepository
{
    /** @param  array{name: string, category_id: int, unit: string, price: string, stock_quantity: int}  $fields */
    public function create(int $supplierUserId, array $fields): int;

    /** The product when it belongs to that supplier, locked for the rest of the write; otherwise null. */
    public function findOwned(int $supplierUserId, int $productId): ?Product;

    /** @param  array{name: string, category_id: int, unit: string, price: string, stock_quantity: int}  $fields */
    public function update(int $productId, array $fields): void;

    public function deactivate(int $productId): void;

    /** Active, and its supplier approved and active (AC 3.5, 5.4). */
    public function isAvailable(int $productId): bool;
}
