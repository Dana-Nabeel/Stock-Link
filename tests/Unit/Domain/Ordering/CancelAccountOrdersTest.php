<?php

use App\Domain\Ordering\CancelAccountOrders;
use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\Ports\AccountOrders;
use App\Domain\Ordering\Ports\CancellationNotifier;
use App\Domain\Ordering\Ports\OrderRepository;
use App\Domain\Ordering\ReasonCode;
use App\Domain\Ordering\StatusChange;

/*
 * Story 11, cancelling a deactivated account's orders with in-memory ports: which stock returns, who is told and what
 * the timeline says. HTTP, the database and races are in tests/Feature.
 */

/** The orders of the account, and every write in the order it was made. */
final class CancelTestOrders implements AccountOrders, OrderRepository
{
    /** @var list<IncomingOrder> */
    public array $open = [];

    /** @var list<int> orders another request moved on first */
    public array $lost = [];

    /** @var list<array{int, StatusChange}> */
    public array $changes = [];

    /** @var list<list<int>> */
    public array $returned = [];

    /** @var list<int> */
    public array $askedFor = [];

    public function lockOpen(int $userId): array
    {
        $this->askedFor[] = $userId;

        return $this->open;
    }

    public function returnStock(array $orderIds): void
    {
        $this->returned[] = $orderIds;
    }

    public function changeStatus(IncomingOrder $order, StatusChange $change): bool
    {
        if (in_array($order->id, $this->lost, true)) {
            return false;
        }
        $this->changes[] = [$order->id, $change];

        return true;
    }

    public function findForSupplier(int $orderId, int $supplierUserId): ?IncomingOrder
    {
        throw new LogicException('Not used.');
    }

    public function lockPendingCreatedUntil(DateTimeImmutable $time, int $limit): array
    {
        throw new LogicException('Not used.');
    }

    public function takeStock(int $orderId): array
    {
        throw new LogicException('Not used.');
    }
}

final class CancelTestNotifier implements CancellationNotifier
{
    /** @var list<array{int, string, ReasonCode}> */
    public array $told = [];

    public function accountDeactivated(int $userId, IncomingOrder $order, ReasonCode $reason): void
    {
        $this->told[] = [$userId, $order->reference, $reason];
    }
}

beforeEach(function () {
    $this->orders = new CancelTestOrders;
    $this->notifier = new CancelTestNotifier;
    $this->now = new DateTimeImmutable('2026-12-29 10:00:00', new DateTimeZone('UTC'));
    $this->given = fn (int $id, OrderStatus $status) => $this->orders->open[] = new IncomingOrder($id, "SL-{$id}", $status, $this->now, 500 + $id, 800 + $id);
    $this->cancel = fn (ReasonCode $reason) => (new CancelAccountOrders($this->orders, $this->orders, $this->notifier))(8, $reason, 99, $this->now);
});

test('ac_11_2_open_orders_are_cancelled_and_only_taken_stock_returns', function () {
    ($this->given)(1, OrderStatus::Pending);
    ($this->given)(2, OrderStatus::Confirmed);
    ($this->given)(3, OrderStatus::Ready);

    ($this->cancel)(ReasonCode::SupplierDeactivated);

    expect($this->orders->askedFor)->toBe([8])
        ->and(array_column($this->orders->changes, 0))->toBe([1, 2, 3])
        ->and($this->orders->returned)->toBe([[2, 3]]);
    foreach ($this->orders->changes as [, $change]) {
        expect($change)->toEqual(new StatusChange(OrderStatus::Cancelled, 99, $this->now, ReasonCode::SupplierDeactivated));
    }
});

test('ac_11_2_the_other_side_of_each_order_is_told', function (ReasonCode $reason, array $told) {
    ($this->given)(1, OrderStatus::Pending);
    ($this->given)(2, OrderStatus::Confirmed);

    ($this->cancel)($reason);

    expect($this->notifier->told)->toBe([[$told[0], 'SL-1', $reason], [$told[1], 'SL-2', $reason]]);
})->with([
    'the stores of a supplier' => [ReasonCode::SupplierDeactivated, [501, 502]],
    'the suppliers of a store' => [ReasonCode::StoreDeactivated, [801, 802]],
]);

test('ac_11_2_an_order_that_moved_on_first_is_left_alone', function () {
    ($this->given)(1, OrderStatus::Confirmed);
    ($this->given)(2, OrderStatus::Confirmed);
    $this->orders->lost = [1];

    ($this->cancel)(ReasonCode::StoreDeactivated);

    expect(array_column($this->orders->changes, 0))->toBe([2])
        ->and($this->orders->returned)->toBe([[2]])
        ->and(array_column($this->notifier->told, 1))->toBe(['SL-2']);
});

test('ac_11_2_no_stock_is_touched_without_taken_stock', function (array $statuses) {
    foreach ($statuses as $index => $status) {
        ($this->given)($index + 1, $status);
    }

    ($this->cancel)(ReasonCode::StoreDeactivated);

    expect($this->orders->returned)->toBe([])
        ->and($this->notifier->told)->toHaveCount(count($statuses));
})->with([
    'no order' => [[]],
    'only pending orders' => [[OrderStatus::Pending, OrderStatus::Pending]],
]);
