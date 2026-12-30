<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

use App\Domain\Ordering\IncomingOrder;

/** The orders of an account that is being deactivated. Every method runs inside the caller's transaction. */
interface AccountOrders
{
    /**
     * Every `pending`, `confirmed` and `ready` order of that supplier or store, by id, locked until the transaction
     * ends. A submission the store has in progress is waited for, so its orders are included.
     *
     * @return list<IncomingOrder>
     */
    public function lockOpen(int $userId): array;

    /**
     * Puts the units of these orders back in stock, in product id order (domain invariants 21 and 32). A product never
     * gets more than the most it can have.
     *
     * @param  non-empty-list<int>  $orderIds
     */
    public function returnStock(array $orderIds): void;
}
