<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\Email;
use App\Domain\Identity\LoginAttempts;

interface LoginAttemptRepository
{
    /**
     * The attempts of this email, locked until the unit of work ends, so two parallel logins for the same email
     * are counted one after the other (threat model 1, Spoofing).
     */
    public function lockFor(Email $email): LoginAttempts;

    public function save(Email $email, LoginAttempts $attempts): void;
}
