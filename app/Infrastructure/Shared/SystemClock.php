<?php

namespace App\Infrastructure\Shared;

use App\Domain\Shared\Ports\Clock;
use DateTimeImmutable;
use Illuminate\Support\Facades\Date;

final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return Date::now()->toDateTimeImmutable();
    }
}
