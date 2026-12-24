<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** Fields a rejected applicant may replace (AC 13.8); email and role are not among them. */
final readonly class ReapplicationInput
{
    public function __construct(
        public string $token,
        public string $name,
        public string $password,
        public string $passwordConfirmation,
        public string $businessName,
        public ?string $licenseNumber,
        public string $phone,
        public string $ip,
    ) {}
}
