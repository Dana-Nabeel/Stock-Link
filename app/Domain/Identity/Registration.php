<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** A supplier or store registration in scope for a decision: its user exists and its email is verified (Story 14). */
final readonly class Registration
{
    public function __construct(
        public int $userId,
        public Role $role,
        public Email $email,
        public ApprovalStatus $approvalStatus,
    ) {}
}
