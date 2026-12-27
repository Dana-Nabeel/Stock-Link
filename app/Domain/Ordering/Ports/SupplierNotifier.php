<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

use App\Domain\Ordering\PlacedOrder;

interface SupplierNotifier
{
    /** One `order.submitted` notification to the order's supplier (AC 6.3), stored in the same transaction. */
    public function orderSubmitted(PlacedOrder $order): void;
}
