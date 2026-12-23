<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** What registration needs to know about an existing account with the same email. */
final readonly class Applicant
{
    public function __construct(
        public int $id,
        public Role $role,
        public bool $emailVerified,
        public ?ApprovalStatus $approvalStatus,
    ) {}
}
