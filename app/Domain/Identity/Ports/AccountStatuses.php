<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\AccountStatus;
use DateTimeImmutable;

interface AccountStatuses
{
    /** False, with nothing written, when the account no longer has the `$from` status: another administrator was first. */
    public function change(int $userId, AccountStatus $from, AccountStatus $to, DateTimeImmutable $at): bool;
}
