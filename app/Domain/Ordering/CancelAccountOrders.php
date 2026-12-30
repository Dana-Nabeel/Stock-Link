<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Ordering\Ports\AccountOrders;
use App\Domain\Ordering\Ports\CancellationNotifier;
use App\Domain\Ordering\Ports\OrderRepository;
use DateTimeImmutable;

/**
 * AC 11.2, 11.3: cancels the open orders of a deactivated supplier or store, returns the stock that confirming took,
 * and tells the other side of each order. Runs inside the transaction of DeactivateAccount.
 */
final readonly class CancelAccountOrders
{
    public function __construct(
        private AccountOrders $accountOrders,
        private OrderRepository $orders,
        private CancellationNotifier $notifier,
    ) {}

    /** @param  ReasonCode::SupplierDeactivated|ReasonCode::StoreDeactivated  $reason  whose account it is */
    public function __invoke(int $userId, ReasonCode $reason, int $administratorId, DateTimeImmutable $now): void
    {
        $change = new StatusChange(OrderStatus::Cancelled, $administratorId, $now, $reason);
        $stockTaken = [];
        foreach ($this->accountOrders->lockOpen($userId) as $order) {
            if (! $this->orders->changeStatus($order, $change)) {
                continue;
            }
            if ($order->status !== OrderStatus::Pending) {
                $stockTaken[] = $order->id;
            }
            $other = $reason === ReasonCode::SupplierDeactivated ? $order->storeUserId : $order->supplierUserId;
            $this->notifier->accountDeactivated($other, $order, $reason);
        }
        if ($stockTaken !== []) {
            $this->accountOrders->returnStock($stockTaken);
        }
    }
}
