<?php

namespace App\Infrastructure\Identity\Queries;

use Illuminate\Database\ConnectionInterface;

/**
 * AC 14.2, 14.3: the details of one registration in the pending queue, with the applicant's email and phone. Anything
 * else (decided, unverified, an administrator, no user) is null, answered as NotFound with one body.
 */
final readonly class RegistrationDetails
{
    public function __construct(private ConnectionInterface $db) {}

    /** @return array{id: int, role: string, name: string, business_name: string, license_number: ?string, email: string, phone: string, submitted_at: string}|null */
    public function forUser(int $userId): ?array
    {
        foreach (['suppliers' => 'supplier', 'stores' => 'store'] as $table => $role) {
            $row = $this->db->table($table)
                ->join('users', 'users.id', '=', "{$table}.user_id")
                ->where("{$table}.user_id", $userId)
                ->where('users.role', $role)
                ->whereNotNull('users.email_verified_at')
                ->where("{$table}.approval_status", 'pending')
                ->first(['users.id', 'users.name', 'users.email', "{$table}.business_name", "{$table}.license_number", "{$table}.phone", "{$table}.submitted_at"]);

            if ($row !== null) {
                return [
                    'id' => (int) $row->id,
                    'role' => $role,
                    'name' => $row->name,
                    'business_name' => $row->business_name,
                    'license_number' => $row->license_number,
                    'email' => $row->email,
                    'phone' => $row->phone,
                    'submitted_at' => (new \DateTimeImmutable($row->submitted_at, new \DateTimeZone('UTC')))->format(DATE_ATOM),
                ];
            }
        }

        return null;
    }
}
