<?php

namespace App\Infrastructure\Identity\Queries;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * The registration queue Story 2 shows: verified email, pending, oldest first, 50 per page (domain invariant 29).
 */
final readonly class PendingRegistrations
{
    public const int PER_PAGE = 50;

    public function __construct(private ConnectionInterface $db) {}

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public function page(int $page): array
    {
        $query = $this->profiles('suppliers', 'supplier')->unionAll($this->profiles('stores', 'store'));
        $all = $query->newQuery()->fromSub($query, 'queue');

        $total = (clone $all)->count();
        $items = $page < 1 ? [] : (clone $all)
            ->orderBy('created_at')->orderBy('id')
            ->forPage($page, self::PER_PAGE)
            ->get()
            ->map(fn (object $row) => (array) $row)
            ->all();

        return ['items' => array_values($items), 'total' => $total];
    }

    private function profiles(string $table, string $role): Builder
    {
        return $this->db->table($table)
            ->join('users', 'users.id', '=', "{$table}.user_id")
            ->whereNotNull('users.email_verified_at')
            ->where("{$table}.approval_status", 'pending')
            ->select([
                "{$table}.id",
                "{$table}.user_id",
                $this->db->raw("'{$role}' as role"),
                "{$table}.business_name",
                "{$table}.created_at",
            ]);
    }
}
