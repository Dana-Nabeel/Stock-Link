<?php

namespace App\Infrastructure\Catalog\Queries;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * The supplier directory a store owner sees (AC 4.1, 4.3, domain invariant 13): approved suppliers whose account is
 * active, by business name then id, 50 a page. Only the supplier row id and business name leave this query.
 */
final readonly class StoreDirectory
{
    public const int PER_PAGE = 50;

    public function __construct(private ConnectionInterface $db) {}

    /** Limits a `suppliers` query to suppliers a store may see. */
    public static function scope(Builder $suppliers): Builder
    {
        return $suppliers
            ->join('users', 'users.id', '=', 'suppliers.user_id')
            ->where('suppliers.approval_status', 'approved')
            ->where('users.status', 'active');
    }

    /** @return array{items: list<array{id: int, business_name: string}>, total: int} */
    public function page(int $page): array
    {
        $visible = self::scope($this->db->table('suppliers'));
        $total = (clone $visible)->count();
        $items = $page < 1 ? [] : (clone $visible)
            ->orderBy('suppliers.business_name')->orderBy('suppliers.id')
            ->forPage($page, self::PER_PAGE)
            ->get(['suppliers.id', 'suppliers.business_name'])
            ->map(fn (object $row) => ['id' => (int) $row->id, 'business_name' => (string) $row->business_name])
            ->all();

        return ['items' => array_values($items), 'total' => $total];
    }

    /** @return array{id: int, business_name: string}|null */
    public function find(int $supplierId): ?array
    {
        $row = self::scope($this->db->table('suppliers'))
            ->where('suppliers.id', $supplierId)
            ->first(['suppliers.id', 'suppliers.business_name']);

        return $row === null ? null : ['id' => (int) $row->id, 'business_name' => (string) $row->business_name];
    }
}
