<?php

namespace App\Infrastructure\Catalog\Queries;

use Illuminate\Database\ConnectionInterface;

/** The supplier's own product list (AC 3.1, 3.4, 3.5, 12.3): newest first, 50 a page, with both category names. */
final readonly class SupplierProducts
{
    public const int PER_PAGE = 50;

    public function __construct(private ConnectionInterface $db) {}

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public function page(int $supplierUserId, int $page): array
    {
        $own = $this->db->table('products')
            ->join('suppliers', 'suppliers.id', '=', 'products.supplier_id')
            ->where('suppliers.user_id', $supplierUserId);

        $total = (clone $own)->count();
        $items = $page < 1 ? [] : (clone $own)
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->orderByDesc('products.id')
            ->forPage($page, self::PER_PAGE)
            ->get([
                'products.id', 'products.name', 'products.category_id', 'categories.name_ar as category_name_ar',
                'categories.name_en as category_name_en', 'products.unit', 'products.price', 'products.stock_quantity',
                'products.is_active',
            ])
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'category_id' => (int) $row->category_id,
                'category_name_ar' => $row->category_name_ar,
                'category_name_en' => $row->category_name_en,
                'unit' => $row->unit,
                'price' => (string) $row->price,
                'stock_quantity' => (int) $row->stock_quantity,
                'is_active' => (bool) $row->is_active,
            ])
            ->all();

        return ['items' => array_values($items), 'total' => $total];
    }
}
