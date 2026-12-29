<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\PlacedOrder;
use App\Domain\Ordering\Ports\SupplierNotifier;
use App\Infrastructure\Notifications\UserNotifier;
use App\Infrastructure\Ordering\Notifications\OrderSubmitted;
use App\Models\User;

final readonly class DatabaseSupplierNotifier implements SupplierNotifier
{
    public function __construct(private UserNotifier $notifier) {}

    public function orderSubmitted(PlacedOrder $order): void
    {
        $supplier = User::query()->findOrFail($order->supplierUserId);

        $this->notifier->send($supplier, new OrderSubmitted($order->id, $order->reference));
    }
}
