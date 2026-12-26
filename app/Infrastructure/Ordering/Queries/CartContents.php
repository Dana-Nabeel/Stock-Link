<?php

namespace App\Infrastructure\Ordering\Queries;

use App\Domain\Ordering\CartSummary;
use Illuminate\Database\ConnectionInterface;

/**
 * The logged-in store's cart (AC 5.1, 5.7): lines grouped by supplier (by business name, then id), each group's lines
 * by product name, then line id, at the price seen when they were added. A cart has at most 200 lines, so it is one page.
 */
final readonly class CartContents
{
    public function __construct(private ConnectionInterface $db) {}

    /** @return array{groups: list<array<string, mixed>>, line_count: int, total: string} */
    public function forStore(int $storeUserId): array
    {
        $lines = $this->db->table('cart_items')
            ->join('stores', 'stores.id', '=', 'cart_items.store_id')
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->join('suppliers', 'suppliers.id', '=', 'products.supplier_id')
            ->where('stores.user_id', $storeUserId)
            ->orderBy('suppliers.business_name')->orderBy('suppliers.id')
            ->orderBy('products.name')->orderBy('cart_items.id')
            ->get(['suppliers.id as supplier_id', 'suppliers.business_name', 'cart_items.id', 'cart_items.product_id',
                'products.name', 'products.unit', 'cart_items.price_seen', 'cart_items.quantity'])
            ->map(fn (object $row) => [
                'supplier_id' => (int) $row->supplier_id,
                'business_name' => (string) $row->business_name,
                'id' => (int) $row->id,
                'product_id' => (int) $row->product_id,
                'name' => (string) $row->name,
                'unit' => (string) $row->unit,
                'price' => (string) $row->price_seen,
                'quantity' => (int) $row->quantity,
            ])
            ->values()
            ->all();

        return CartSummary::of($lines);
    }
}
