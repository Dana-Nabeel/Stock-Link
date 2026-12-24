<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use DateTimeImmutable;

interface AuthLog
{
    /** One record per login attempt (spec 4.1 "Audit records"); the adapter never writes the email itself. */
    public function record(string $email, string $code, string $ip, DateTimeImmutable $at): void;
}
