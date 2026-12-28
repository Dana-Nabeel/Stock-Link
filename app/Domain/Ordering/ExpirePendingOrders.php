<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Ordering\Ports\OrderRepository;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 7.13: cancels every order that has been `pending` for 72 hours, 100 per transaction (threat model 7). */
final readonly class ExpirePendingOrders
{
    public const int BATCH = 100;

    public function __construct(
        private OrderRepository $orders,
        private OrderExpiry $expiry,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** The number of orders cancelled. */
    public function __invoke(): int
    {
        $now = $this->clock->now();
        $cancelled = 0;
        do {
            [$found, $done] = $this->unitOfWork->run(function () use ($now): Result {
                $due = $this->orders->lockPendingCreatedUntil(OrderExpiry::cutoff($now), self::BATCH);

                return Result::ok([count($due), count(array_filter($due, fn (IncomingOrder $order) => $this->expiry->cancel($order, $now)))]);
            })->value;
            $cancelled += $done;
        } while ($found === self::BATCH);

        return $cancelled;
    }
}
