<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\ApprovalStatus;
use App\Domain\Identity\Email;
use App\Domain\Identity\LoginAccount;
use App\Domain\Identity\Ports\AccountRepository;
use App\Domain\Identity\Role;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

final readonly class DatabaseAccountRepository implements AccountRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function findForLogin(Email $email): ?LoginAccount
    {
        return self::toAccount($this->query()->where('users.email', $email->value)->first());
    }

    public function findById(int $id): ?LoginAccount
    {
        return self::toAccount($this->query()->where('users.id', $id)->first());
    }

    private function query(): Builder
    {
        return $this->db->table('users')
            ->leftJoin('suppliers', 'suppliers.user_id', '=', 'users.id')
            ->leftJoin('stores', 'stores.user_id', '=', 'users.id')
            ->select([
                'users.id', 'users.role', 'users.name', 'users.password', 'users.status', 'users.email_verified_at',
                $this->db->raw('COALESCE(suppliers.approval_status, stores.approval_status) AS approval_status'),
            ]);
    }

    private static function toAccount(?object $row): ?LoginAccount
    {
        if ($row === null) {
            return null;
        }

        return new LoginAccount(
            id: (int) $row->id,
            role: Role::from($row->role),
            name: $row->name,
            passwordHash: $row->password,
            emailVerified: $row->email_verified_at !== null,
            approvalStatus: $row->approval_status === null ? null : ApprovalStatus::from($row->approval_status),
            status: AccountStatus::from($row->status),
        );
    }
}
