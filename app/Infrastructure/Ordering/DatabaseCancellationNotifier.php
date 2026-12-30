<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\Ports\CancellationNotifier;
use App\Domain\Ordering\ReasonCode;
use App\Infrastructure\Notifications\UserNotifier;
use App\Infrastructure\Ordering\Notifications\OrderCancelledAccountDeactivated;
use App\Models\User;

final readonly class DatabaseCancellationNotifier implements CancellationNotifier
{
    public function __construct(private UserNotifier $notifier) {}

    public function accountDeactivated(int $userId, IncomingOrder $order, ReasonCode $reason): void
    {
        $this->notifier->send(User::query()->findOrFail($userId), new OrderCancelledAccountDeactivated($order->id, $order->reference, $reason));
    }
}
