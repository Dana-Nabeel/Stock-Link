<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\CartLine;
use App\Domain\Ordering\CartProduct;
use App\Domain\Ordering\Ports\CartRepository;
use Illuminate\Database\ConnectionInterface;

/** Cart lines, always reached through the store row of the logged-in user (threat model 5). */
final readonly class DatabaseCartRepository implements CartRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function lockStore(int $storeUserId): int
    {
        return (int) $this->db->table('stores')->where('user_id', $storeUserId)->lockForUpdate()->value('id');
    }

    public function product(int $productId): ?CartProduct
    {
        $row = $this->db->table('products')->where('id', $productId)->first(['id', 'price', 'stock_quantity']);

        return $row === null ? null : new CartProduct((int) $row->id, (string) $row->price, (int) $row->stock_quantity);
    }

    public function lineFor(int $storeId, int $productId): ?CartLine
    {
        return self::line($this->db->table('cart_items')->where('store_id', $storeId)->where('product_id', $productId)->first());
    }

    public function findLine(int $storeId, int $lineId): ?CartLine
    {
        return self::line($this->db->table('cart_items')->where('store_id', $storeId)->where('id', $lineId)->first());
    }

    public function lineCount(int $storeId): int
    {
        return $this->db->table('cart_items')->where('store_id', $storeId)->count();
    }

    /** Domain invariant 31: one statement that adds to the line or creates it, so the unique key never fails. */
    public function add(int $storeId, int $productId, int $quantity, string $price): void
    {
        $now = now();
        $this->db->statement(
            'INSERT INTO cart_items (store_id, product_id, quantity, price_seen, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)
             ON CONFLICT (store_id, product_id) DO UPDATE
             SET quantity = cart_items.quantity + EXCLUDED.quantity, price_seen = EXCLUDED.price_seen, updated_at = EXCLUDED.updated_at',
            [$storeId, $productId, $quantity, $price, $now, $now],
        );
    }

    public function setQuantity(int $lineId, int $quantity): void
    {
        $this->db->table('cart_items')->where('id', $lineId)->update(['quantity' => $quantity, 'updated_at' => now()]);
    }

    public function remove(int $lineId): void
    {
        $this->db->table('cart_items')->where('id', $lineId)->delete();
    }

    private static function line(?object $row): ?CartLine
    {
        return $row === null ? null : new CartLine((int) $row->id, (int) $row->product_id, (int) $row->quantity);
    }
}
