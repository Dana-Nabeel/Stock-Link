<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** Only the fields AC 13.1 lists; anything else in the request never reaches the domain (AC 13.15). */
final readonly class RegistrationInput
{
    public function __construct(
        public string $role,
        public string $name,
        public string $email,
        public string $password,
        public string $passwordConfirmation,
        public string $businessName,
        public ?string $licenseNumber,
        public string $phone,
        public string $ip,
    ) {}
}
