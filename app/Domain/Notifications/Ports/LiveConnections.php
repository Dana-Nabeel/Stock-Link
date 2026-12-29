<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Ports;

interface LiveConnections
{
    /**
     * Closes every live-notification connection of the user (domain invariant 35). Deactivating an account calls it
     * (AC 11.1); a live server that does not answer is logged and never stops the caller.
     */
    public function close(int $userId): void;
}
