<?php

namespace App\Infrastructure\Catalog\Queries;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Products a store can see and order (AC 3.5, 4.2, 5.4): active, of an approved supplier whose account is active.
 * Story 4 builds the store catalog on this query.
 */
final readonly class AvailableProducts
{
    public function __construct(private ConnectionInterface $db) {}

    /** Limits a `products` query to available products. */
    public static function scope(Builder $products): Builder
    {
        return $products
            ->join('suppliers', 'suppliers.id', '=', 'products.supplier_id')
            ->join('users', 'users.id', '=', 'suppliers.user_id')
            ->where('products.is_active', true)
            ->where('suppliers.approval_status', 'approved')
            ->where('users.status', 'active');
    }

    /**
     * The available products of a supplier, given by its user id, by name then id.
     *
     * @return list<array<string, mixed>>
     */
    public function forSupplier(int $supplierUserId): array
    {
        return self::scope($this->db->table('products'))
            ->where('suppliers.user_id', $supplierUserId)
            ->orderBy('products.name')->orderBy('products.id')
            ->get(['products.id', 'products.name', 'products.category_id', 'products.unit', 'products.price'])
            ->map(fn (object $row) => ['id' => (int) $row->id] + (array) $row)
            ->all();
    }
}
