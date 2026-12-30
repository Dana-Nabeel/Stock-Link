<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

interface AccountSessions
{
    /** Logs the user out of every browser (AC 11.1). */
    public function deleteAll(int $userId): void;
}
