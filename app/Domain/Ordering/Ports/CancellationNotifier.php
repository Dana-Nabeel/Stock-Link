<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\ReasonCode;

interface CancellationNotifier
{
    /**
     * One `order.cancelled_account_deactivated` notification to that user, stored in the same transaction. It carries
     * the order's reference and whose account was deactivated, nothing else (threat model 11).
     */
    public function accountDeactivated(int $userId, IncomingOrder $order, ReasonCode $reason): void;
}
