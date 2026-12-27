<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

interface SubmissionLimiter
{
    /** Counts one new submission of the store (10 a minute, spec 4.1); over the limit, the seconds to wait instead. */
    public function secondsToWait(int $storeUserId): ?int;
}
