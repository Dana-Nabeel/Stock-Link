<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Applicant;
use App\Domain\Identity\ApplicationUpdate;
use App\Domain\Identity\ApprovalStatus;
use App\Domain\Identity\Email;
use App\Domain\Identity\NewApplicant;
use App\Domain\Identity\Ports\UserRepository;
use App\Domain\Identity\Role;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseUserRepository implements UserRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function findByEmail(Email $email): ?Applicant
    {
        $user = $this->db->table('users')->where('email', $email->value)->first(['id', 'role', 'email_verified_at']);
        if ($user === null) {
            return null;
        }

        $role = Role::from($user->role);
        $status = self::profileTable($role) === null
            ? null
            : $this->db->table(self::profileTable($role))->where('user_id', $user->id)->value('approval_status');

        return new Applicant(
            id: (int) $user->id,
            role: $role,
            emailVerified: $user->email_verified_at !== null,
            approvalStatus: $status === null ? null : ApprovalStatus::from($status),
        );
    }

    public function create(NewApplicant $applicant): int
    {
        $userId = (int) $this->db->table('users')->insertGetId([
            'name' => $applicant->name,
            'email' => $applicant->email->value,
            'password' => $applicant->passwordHash,
            'role' => $applicant->role->value,
            'status' => 'active',
            'created_at' => $applicant->at,
            'updated_at' => $applicant->at,
        ]);

        $this->db->table((string) self::profileTable($applicant->role))->insert([
            'user_id' => $userId,
            'business_name' => $applicant->businessName,
            'license_number' => $applicant->licenseNumber,
            'phone' => $applicant->phone,
            'approval_status' => ApprovalStatus::Pending->value,
            'registered_ip' => $applicant->ip,
            'created_at' => $applicant->at,
            'updated_at' => $applicant->at,
        ]);

        return $userId;
    }

    public function markEmailVerified(int $userId, DateTimeImmutable $at): void
    {
        $verified = $this->db->table('users')->where('id', $userId)->whereNull('email_verified_at')
            ->update(['email_verified_at' => $at, 'updated_at' => $at]);

        // Story 14: the registration enters the queue now.
        $role = $this->roleOf($userId);
        $table = $role === null ? null : self::profileTable($role);
        if ($verified === 1 && $table !== null) {
            $this->db->table($table)->where('user_id', $userId)->update(['submitted_at' => $at]);
        }
    }

    public function roleOf(int $userId): ?Role
    {
        $role = $this->db->table('users')->where('id', $userId)->value('role');

        return $role === null ? null : Role::from($role);
    }

    public function replaceRejectedApplication(int $userId, ApplicationUpdate $update): bool
    {
        $role = $this->roleOf($userId);
        $table = $role === null ? null : self::profileTable($role);
        if ($table === null) {
            return false;
        }

        $changed = $this->db->table($table)
            ->where('user_id', $userId)
            ->where('approval_status', ApprovalStatus::Rejected->value)
            ->update([
                'business_name' => $update->businessName,
                'license_number' => $update->licenseNumber,
                'phone' => $update->phone,
                'approval_status' => ApprovalStatus::Pending->value,
                'rejection_reason' => null,
                'decided_by' => null,
                'decided_at' => null,
                'registered_ip' => $update->ip,
                'submitted_at' => $update->at,
                'updated_at' => $update->at,
            ]);
        if ($changed !== 1) {
            return false;
        }

        $this->db->table('users')->where('id', $userId)->update([
            'name' => $update->name,
            'password' => $update->passwordHash,
            'updated_at' => $update->at,
        ]);

        return true;
    }

    private static function profileTable(Role $role): ?string
    {
        return match ($role) {
            Role::Supplier => 'suppliers',
            Role::Store => 'stores',
            Role::Admin => null,
        };
    }
}
