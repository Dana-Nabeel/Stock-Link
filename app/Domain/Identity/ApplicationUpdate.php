<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use DateTimeImmutable;

/** The replacement fields of a re-application (AC 13.8). */
final readonly class ApplicationUpdate
{
    public function __construct(
        public string $name,
        public string $passwordHash,
        public string $businessName,
        public ?string $licenseNumber,
        public string $phone,
        public string $ip,
        public DateTimeImmutable $at,
    ) {}
}
