<?php

namespace App\Infrastructure\Identity\Queries;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;

/**
 * Story 11: one approved supplier or store with its contact details and how many open orders a deactivation would
 * cancel. Anything else (undecided, rejected, an administrator, no user) is null, answered as NotFound.
 */
final readonly class AccountDetails
{
    public function __construct(private ConnectionInterface $db) {}

    /** @return array<string, mixed>|null */
    public function forUser(int $userId): ?array
    {
        foreach (['suppliers' => 'supplier_id', 'stores' => 'store_id'] as $table => $side) {
            $row = $this->db->table($table)
                ->join('users', 'users.id', '=', "{$table}.user_id")
                ->where("{$table}.user_id", $userId)
                ->where("{$table}.approval_status", 'approved')
                ->first(['users.id', 'users.role', 'users.name', 'users.email', 'users.status', "{$table}.id as profile_id",
                    "{$table}.business_name", "{$table}.license_number", "{$table}.phone", "{$table}.decided_at"]);

            if ($row !== null) {
                return [
                    'id' => (int) $row->id,
                    'role' => $row->role,
                    'name' => $row->name,
                    'business_name' => $row->business_name,
                    'status' => $row->status,
                    'license_number' => $row->license_number,
                    'email' => $row->email,
                    'phone' => $row->phone,
                    'approved_at' => (new DateTimeImmutable($row->decided_at, new DateTimeZone('UTC')))->format(DATE_ATOM),
                    'open_orders' => $this->openOrders($side, (int) $row->profile_id),
                ];
            }
        }

        return null;
    }

    /** @return array{pending: int, confirmed: int, ready: int} */
    private function openOrders(string $side, int $profileId): array
    {
        $counts = $this->db->table('orders')
            ->where($side, $profileId)
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) AS orders')
            ->pluck('orders', 'status');

        return [
            'pending' => (int) $counts->get('pending'),
            'confirmed' => (int) $counts->get('confirmed'),
            'ready' => (int) $counts->get('ready'),
        ];
    }
}
