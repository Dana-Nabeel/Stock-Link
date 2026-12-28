<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Ordering\Ports\OrderNotifier;
use App\Domain\Ordering\Ports\OrderRepository;
use DateTimeImmutable;

/**
 * Domain invariant 23: an order still `pending` 72 hours after its creation is cancelled as expired, by the job
 * (AC 7.13) or at the supplier's first action after that time (AC 7.14). Both sides are told.
 */
final readonly class OrderExpiry
{
    public const int HOURS = 72;

    public function __construct(private OrderRepository $orders, private OrderNotifier $notifier) {}

    /** Orders created at this time or before have expired. */
    public static function cutoff(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->modify('-'.self::HOURS.' hours');
    }

    public static function isDue(IncomingOrder $order, DateTimeImmutable $now): bool
    {
        return $order->status === OrderStatus::Pending && $order->createdAt <= self::cutoff($now);
    }

    /** False when another request changed the order first. */
    public function cancel(IncomingOrder $order, DateTimeImmutable $now): bool
    {
        $change = new StatusChange(OrderStatus::Cancelled, null, $now, ReasonCode::Expired);
        if (! $this->orders->changeStatus($order, $change)) {
            return false;
        }
        $this->notifier->statusChanged($order->storeUserId, $order, $change);
        $this->notifier->statusChanged($order->supplierUserId, $order, $change);

        return true;
    }
}
