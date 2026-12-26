<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\ApprovalStatus;
use App\Domain\Identity\Decision;
use App\Domain\Identity\Email;
use App\Domain\Identity\Ports\RegistrationReviews;
use App\Domain\Identity\Registration;
use App\Domain\Identity\Role;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseRegistrationReviews implements RegistrationReviews
{
    public function __construct(private ConnectionInterface $db) {}

    public function findInScope(int $userId): ?Registration
    {
        $user = $this->db->table('users')
            ->where('id', $userId)
            ->whereIn('role', [Role::Supplier->value, Role::Store->value])
            ->whereNotNull('email_verified_at')
            ->first(['id', 'role', 'email']);
        if ($user === null) {
            return null;
        }

        $role = Role::from($user->role);
        $status = $this->db->table(self::table($role))->where('user_id', $userId)->value('approval_status');

        return $status === null ? null : new Registration(
            (int) $user->id,
            $role,
            Email::fromStored($user->email),
            ApprovalStatus::from($status),
        );
    }

    public function decide(Registration $registration, Decision $decision): bool
    {
        // The WHERE on the status makes the decision conditional: of two racing decisions, the second updates nothing.
        return $this->db->table(self::table($registration->role))
            ->where('user_id', $registration->userId)
            ->where('approval_status', ApprovalStatus::Pending->value)
            ->update([
                'approval_status' => $decision->status->value,
                'rejection_reason' => $decision->reason,
                'decided_by' => $decision->decidedBy,
                'decided_at' => $decision->decidedAt,
                'updated_at' => $decision->decidedAt,
            ]) === 1;
    }

    private static function table(Role $role): string
    {
        return $role === Role::Supplier ? 'suppliers' : 'stores';
    }
}
