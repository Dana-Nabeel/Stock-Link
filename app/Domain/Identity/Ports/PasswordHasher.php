<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

interface PasswordHasher
{
    public function hash(string $plain): string;
}
