<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

interface TokenGenerator
{
    /** A random token with at least 256 bits of entropy, safe in a URL path. */
    public function generate(): string;
}
