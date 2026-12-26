<?php

namespace App\Infrastructure\Catalog;

use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Catalog\Product;
use App\Infrastructure\Catalog\Queries\AvailableProducts;
use Illuminate\Database\ConnectionInterface;

/** Products, always reached through the supplier row of the logged-in user (threat model 3, "Tampering"). */
final readonly class DatabaseProductRepository implements ProductRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function create(int $supplierUserId, array $fields): int
    {
        $now = now();

        return (int) $this->db->table('products')->insertGetId($fields + [
            'supplier_id' => $this->supplierRow($supplierUserId),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function findOwned(int $supplierUserId, int $productId): ?Product
    {
        $row = $this->db->table('products')
            ->where('id', $productId)
            ->where('supplier_id', $this->supplierRow($supplierUserId))
            ->lockForUpdate()
            ->first();

        return $row === null ? null : new Product((int) $row->id, $row->name, (int) $row->category_id, $row->unit,
            (string) $row->price, (int) $row->stock_quantity, (bool) $row->is_active);
    }

    public function update(int $productId, array $fields): void
    {
        $this->db->table('products')->where('id', $productId)->update($fields + ['updated_at' => now()]);
    }

    public function deactivate(int $productId): void
    {
        $this->db->table('products')->where('id', $productId)->update(['is_active' => false, 'updated_at' => now()]);
    }

    public function isAvailable(int $productId): bool
    {
        return AvailableProducts::scope($this->db->table('products'))->where('products.id', $productId)->exists();
    }

    private function supplierRow(int $supplierUserId): int
    {
        return (int) $this->db->table('suppliers')->where('user_id', $supplierUserId)->value('id');
    }
}
