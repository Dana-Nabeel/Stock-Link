<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Ports\TokenGenerator;

final class RandomTokenGenerator implements TokenGenerator
{
    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }
}
