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
    public const int PER_PAGE = 50;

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
     * One page of a supplier's catalog for a store (AC 4.2, 4.4): by name then id, 50 a page, with both category
     * names. The supplier is its row id, already checked against the store directory.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function page(int $supplierId, int $page): array
    {
        $products = self::scope($this->db->table('products'))->where('products.supplier_id', $supplierId);
        $total = (clone $products)->count();
        $items = $page < 1 ? [] : (clone $products)
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->orderBy('products.name')->orderBy('products.id')
            ->forPage($page, self::PER_PAGE)
            ->get(['products.id', 'products.name', 'categories.name_ar as category_name_ar',
                'categories.name_en as category_name_en', 'products.unit', 'products.price'])
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'category_name_ar' => $row->category_name_ar,
                'category_name_en' => $row->category_name_en,
                'unit' => $row->unit,
                'price' => (string) $row->price,
            ])
            ->all();

        return ['items' => array_values($items), 'total' => $total];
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
