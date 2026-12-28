<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\Ports\OrderNotifier;
use App\Domain\Ordering\StatusChange;
use App\Infrastructure\Ordering\Notifications\OrderStatusChanged;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

final class DatabaseOrderNotifier implements OrderNotifier
{
    public function statusChanged(int $userId, IncomingOrder $order, StatusChange $change): void
    {
        Notification::sendNow(User::query()->findOrFail($userId), new OrderStatusChanged($order->id, $order->reference, $change));
    }
}
