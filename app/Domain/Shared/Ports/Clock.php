<?php

declare(strict_types=1);

namespace App\Domain\Shared\Ports;

use DateTimeImmutable;

/** Every time in the domain comes from here, so tests set "now" exactly (spec 4.0 "Time"). */
interface Clock
{
    public function now(): DateTimeImmutable;
}
