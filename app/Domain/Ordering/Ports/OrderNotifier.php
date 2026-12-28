<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\StatusChange;

interface OrderNotifier
{
    /** One `order.status_changed` notification to that user, stored in the same transaction (AC 7.2, 7.13). */
    public function statusChanged(int $userId, IncomingOrder $order, StatusChange $change): void;
}
