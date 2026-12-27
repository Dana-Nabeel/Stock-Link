<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\PlacedOrder;
use App\Domain\Ordering\Ports\SupplierNotifier;
use App\Infrastructure\Ordering\Notifications\OrderSubmitted;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

final class DatabaseSupplierNotifier implements SupplierNotifier
{
    public function orderSubmitted(PlacedOrder $order): void
    {
        $supplier = User::query()->findOrFail($order->supplierUserId);

        Notification::sendNow($supplier, new OrderSubmitted($order->id, $order->reference));
    }
}
