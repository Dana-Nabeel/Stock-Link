<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use DateTimeImmutable;

/** A new pending, unverified account with its profile, written in one transaction (domain invariants 6 and 7). */
final readonly class NewApplicant
{
    public function __construct(
        public Role $role,
        public string $name,
        public Email $email,
        public string $passwordHash,
        public string $businessName,
        public ?string $licenseNumber,
        public string $phone,
        public string $ip,
        public DateTimeImmutable $at,
    ) {}
}
