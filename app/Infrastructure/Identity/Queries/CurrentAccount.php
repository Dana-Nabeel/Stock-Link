<?php

namespace App\Infrastructure\Identity\Queries;

use Illuminate\Database\ConnectionInterface;

/** GET /api/me: what the SPA shows about the signed-in account, and nothing else. */
final readonly class CurrentAccount
{
    public function __construct(private ConnectionInterface $db) {}

    /** @return array{role: string, name: string, business_name: ?string} */
    public function forUser(int $id): array
    {
        $row = $this->db->table('users')
            ->leftJoin('suppliers', 'suppliers.user_id', '=', 'users.id')
            ->leftJoin('stores', 'stores.user_id', '=', 'users.id')
            ->where('users.id', $id)
            ->first(['users.role', 'users.name', $this->db->raw('COALESCE(suppliers.business_name, stores.business_name) AS business_name')]);

        return ['role' => $row->role, 'name' => $row->name, 'business_name' => $row->business_name];
    }
}
