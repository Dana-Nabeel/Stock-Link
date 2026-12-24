<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\Email;

interface EmailSendLimiter
{
    /** Counts one registration email for the address; false when 3 were already sent in the last hour (AC 13.11). */
    public function tryConsume(Email $email): bool;
}
