<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

interface PasswordVerifier
{
    /**
     * Checks the password against the stored hash. With no hash (no account for the email) it checks a dummy hash of
     * the same cost, so both answers take the same time (domain invariant 3, AC 1.2).
     */
    public function verify(string $plain, ?string $hash): bool;
}
