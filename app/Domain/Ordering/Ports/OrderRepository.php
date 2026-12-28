<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\StatusChange;
use App\Domain\Ordering\StockShortage;
use DateTimeImmutable;

/** Stored orders and their status changes. Every method runs inside the caller's transaction. */
interface OrderRepository
{
    /** The order when it is addressed to that supplier's user; otherwise null (domain invariant 24). */
    public function findForSupplier(int $orderId, int $supplierUserId): ?IncomingOrder;

    /**
     * The oldest `pending` orders created at `$time` or before, locked until the transaction ends. An order that
     * another request is changing at this moment is left out.
     *
     * @return list<IncomingOrder>
     */
    public function lockPendingCreatedUntil(DateTimeImmutable $time, int $limit): array;

    /**
     * Moves the order on from the status it was read with and adds the entry to its timeline. False, with nothing
     * written, when the status is no longer that one (domain invariant 20).
     */
    public function changeStatus(IncomingOrder $order, StatusChange $change): bool;

    /**
     * Reduces the stock of every product of the order, in product id order (domain invariants 21 and 32), and returns
     * the products that do not have enough; the caller then rolls back.
     *
     * @return list<StockShortage>
     */
    public function takeStock(int $orderId): array;
}
