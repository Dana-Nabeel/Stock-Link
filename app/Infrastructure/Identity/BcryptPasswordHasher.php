<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Ports\PasswordHasher;

/** Domain invariant 27: bcrypt with cost 12, whatever the environment's default rounds. */
final class BcryptPasswordHasher implements PasswordHasher
{
    public const int COST = 12;

    public function hash(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => self::COST]);
    }
}
