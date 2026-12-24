<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\Email;
use App\Domain\Identity\LoginAccount;

interface AccountRepository
{
    public function findForLogin(Email $email): ?LoginAccount;

    /** Read again on every authenticated request (spec 4.1 "Sessions"). */
    public function findById(int $id): ?LoginAccount;
}
