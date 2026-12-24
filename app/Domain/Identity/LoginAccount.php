<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** An account as login and every later request see it. */
final readonly class LoginAccount
{
    public function __construct(
        public int $id,
        public Role $role,
        public string $name,
        public string $passwordHash,
        public bool $emailVerified,
        public ?ApprovalStatus $approvalStatus,
        public AccountStatus $status,
    ) {}

    /**
     * Why this account may not have a session, or null when it may (AC 1.5, 1.6, 13.20; spec 4.1 "Sessions").
     * Administrators have no registration to approve.
     */
    public function refusal(): ?LoginError
    {
        if ($this->role !== Role::Admin
            && (! $this->emailVerified || $this->approvalStatus !== ApprovalStatus::Approved)) {
            return LoginError::NotApproved;
        }

        return $this->status === AccountStatus::Suspended ? LoginError::AccountSuspended : null;
    }
}
