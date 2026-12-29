<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\Ports\OrderNotifier;
use App\Domain\Ordering\StatusChange;
use App\Infrastructure\Notifications\UserNotifier;
use App\Infrastructure\Ordering\Notifications\OrderStatusChanged;
use App\Models\User;

final readonly class DatabaseOrderNotifier implements OrderNotifier
{
    public function __construct(private UserNotifier $notifier) {}

    public function statusChanged(int $userId, IncomingOrder $order, StatusChange $change): void
    {
        $this->notifier->send(User::query()->findOrFail($userId), new OrderStatusChanged($order->id, $order->reference, $change));
    }
}
