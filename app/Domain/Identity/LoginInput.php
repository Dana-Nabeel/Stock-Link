<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** What the login request carries; role and user id never come from the request (threat model 1, Tampering). */
final readonly class LoginInput
{
    public function __construct(
        public string $email,
        public string $password,
        public string $ip,
    ) {}
}
