<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\Email;

interface RegistrationMailer
{
    public function sendVerification(Email $to, string $token): void;

    /** Tells the owner of an existing account that someone tried to register with it; holds no visitor text. */
    public function sendRegistrationAttempt(Email $to): void;

    public function sendReapplication(Email $to, string $token): void;
}
