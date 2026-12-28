<?php

use App\Domain\Ordering\ChangeOrderStatus;
use App\Domain\Ordering\ExpirePendingOrders;
use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\OrderExpiry;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\OrderStatusError;
use App\Domain\Ordering\Ports\OrderNotifier;
use App\Domain\Ordering\Ports\OrderRepository;
use App\Domain\Ordering\ReasonCode;
use App\Domain\Ordering\StatusChange;
use App\Domain\Ordering\StockShortage;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 7, the status use cases with in-memory ports: the state machine, the order of the checks, reasons, expiry and
 * who is told. HTTP, the database and concurrency are in tests/Feature/Ordering.
 */

final class StatusTestOrders implements OrderRepository
{
    /** @var array<int, IncomingOrder> */
    public array $orders = [];

    /** @var list<array{int, StatusChange}> */
    public array $changes = [];

    /** @var list<int> orders whose stock was asked for */
    public array $taken = [];

    /** @var list<StockShortage> */
    public array $shortages = [];

    /** @var list<array{string, int}> */
    public array $batches = [];

    /** Another request changed the status first. */
    public bool $lost = false;

    public function findForSupplier(int $orderId, int $supplierUserId): ?IncomingOrder
    {
        $order = $this->orders[$orderId] ?? null;

        return $order?->supplierUserId === $supplierUserId ? $order : null;
    }

    public function lockPendingCreatedUntil(DateTimeImmutable $time, int $limit): array
    {
        $this->batches[] = [$time->format('Y-m-d H:i:s'), $limit];
        $due = array_filter($this->orders, fn (IncomingOrder $order) => $order->status === OrderStatus::Pending && $order->createdAt <= $time);

        return array_slice(array_values($due), 0, $limit);
    }

    public function changeStatus(IncomingOrder $order, StatusChange $change): bool
    {
        if ($this->lost) {
            return false;
        }
        $this->changes[] = [$order->id, $change];
        $this->orders[$order->id] = new IncomingOrder($order->id, $order->reference, $change->to, $order->createdAt, $order->storeUserId, $order->supplierUserId);

        return true;
    }

    public function takeStock(int $orderId): array
    {
        $this->taken[] = $orderId;

        return $this->shortages;
    }
}

final class StatusTestNotifier implements OrderNotifier
{
    /** @var list<array{int, int, StatusChange}> */
    public array $told = [];

    public function statusChanged(int $userId, IncomingOrder $order, StatusChange $change): void
    {
        $this->told[] = [$userId, $order->id, $change];
    }
}

final class StatusTestUnitOfWork implements UnitOfWork
{
    /** @var list<bool> whether each transaction was committed */
    public array $committed = [];

    public function run(callable $work): Result
    {
        $result = $work();
        $this->committed[] = $result->ok;

        return $result;
    }
}

const STATUS_STORE_USER = 5;
const STATUS_SUPPLIER_USER = 8;

beforeEach(function () {
    $this->now = new DateTimeImmutable('2026-12-27 10:00:00', new DateTimeZone('UTC'));
    $clock = new class($this->now) implements Clock
    {
        public function __construct(private DateTimeImmutable $now) {}

        public function now(): DateTimeImmutable
        {
            return $this->now;
        }
    };
    $this->orders = new StatusTestOrders;
    $this->notifier = new StatusTestNotifier;
    $this->unitOfWork = new StatusTestUnitOfWork;
    $expiry = new OrderExpiry($this->orders, $this->notifier);
    $this->change = new ChangeOrderStatus($this->orders, $this->notifier, $expiry, $clock, $this->unitOfWork);
    $this->expire = new ExpirePendingOrders($this->orders, $expiry, $clock, $this->unitOfWork);
    $this->given = function (OrderStatus $status = OrderStatus::Pending, string $age = '-1 hour', int $id = 1): void {
        $this->orders->orders[$id] = new IncomingOrder($id, "SL-{$id}", $status, $this->now->modify($age), STATUS_STORE_USER, STATUS_SUPPLIER_USER);
    };
    $this->move = fn (OrderStatus $to, mixed $reason = null, int $supplier = STATUS_SUPPLIER_USER) => ($this->change)($supplier, 1, $to, $reason);
});

test('ac_7_9_only_the_arrows_of_the_state_machine_are_allowed', function (OrderStatus $from) {
    $arrows = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['ready', 'cancelled'],
        'ready' => ['completed', 'cancelled'],
        'completed' => [], 'rejected' => [], 'cancelled' => [],
    ];

    $allowed = array_values(array_filter(OrderStatus::cases(), fn (OrderStatus $to) => $from->canTransitionTo($to)));

    expect(array_column($allowed, 'value'))->toBe($arrows[$from->value]);
})->with(OrderStatus::cases());

test('ac_7_2_each_step_is_recorded_and_told_to_the_store_owner', function (OrderStatus $from, OrderStatus $to, array $taken) {
    ($this->given)($from, '-30 days');
    if ($from === OrderStatus::Pending) {
        ($this->given)();
    }

    $result = ($this->move)($to);

    [[$order, $change]] = $this->orders->changes;
    expect($result->ok)->toBeTrue()
        ->and($order)->toBe(1)
        ->and([$change->to, $change->actorId, $change->at, $change->reasonCode, $change->reasonText])->toBe([$to, STATUS_SUPPLIER_USER, $this->now, null, null])
        ->and($this->orders->taken)->toBe($taken)
        ->and($this->notifier->told)->toBe([[STATUS_STORE_USER, 1, $change]])
        ->and($this->unitOfWork->committed)->toBe([true]);
})->with([
    'confirm' => [OrderStatus::Pending, OrderStatus::Confirmed, [1]],
    'ready' => [OrderStatus::Confirmed, OrderStatus::Ready, []],
    'complete' => [OrderStatus::Ready, OrderStatus::Completed, []],
]);

test('ac_7_7_a_rejection_keeps_its_trimmed_reason_and_takes_no_stock', function (string $reason, string $stored) {
    ($this->given)();

    expect(($this->move)(OrderStatus::Rejected, $reason)->ok)->toBeTrue();

    [[, $change]] = $this->orders->changes;
    expect([$change->to, $change->reasonCode, $change->reasonText])->toBe([OrderStatus::Rejected, ReasonCode::SupplierReason, $stored])
        ->and($this->orders->taken)->toBe([]);
})->with([['  sold out ', 'sold out'], [str_repeat('م', 500), str_repeat('م', 500)]]);

test('ac_7_6_reason_problems', function (mixed $reason, string $problem) {
    ($this->given)();

    $result = ($this->move)(OrderStatus::Rejected, $reason);

    expect($result->error)->toBe(OrderStatusError::ValidationFailed)
        ->and($result->details)->toBe(['errors' => ['reason' => $problem]])
        ->and($this->orders->changes)->toBe([]);
})->with([[null, 'blank'], [" \u{0640}", 'blank'], [str_repeat('x', 501), 'too_long'], [7, 'invalid'], [['x'], 'invalid'], ["a\0", 'invalid']]);

test('ac_7_8_another_suppliers_order_is_not_found', function () {
    ($this->given)(OrderStatus::Pending, '-80 hours');

    expect(($this->move)(OrderStatus::Confirmed, null, 99)->error)->toBe(OrderStatusError::NotFound)
        ->and($this->orders->changes)->toBe([]);
});

test('ac_7_5_a_wrong_step_is_refused_before_the_reason_is_read', function (OrderStatus $from, OrderStatus $to) {
    ($this->given)($from, '-1 hour');

    expect(($this->move)($to)->error)->toBe(OrderStatusError::InvalidTransition)
        ->and($this->orders->changes)->toBe([])
        ->and($this->notifier->told)->toBe([]);
})->with([
    [OrderStatus::Pending, OrderStatus::Ready], [OrderStatus::Pending, OrderStatus::Completed],
    [OrderStatus::Confirmed, OrderStatus::Rejected], [OrderStatus::Completed, OrderStatus::Rejected],
    // A supplier never cancels, although the state machine has these arrows for the system and the administrator.
    [OrderStatus::Pending, OrderStatus::Cancelled], [OrderStatus::Ready, OrderStatus::Cancelled],
]);

test('ac_7_10_missing_stock_is_listed_and_nothing_is_told', function () {
    ($this->given)();
    $this->orders->shortages = [new StockShortage(3, 'Rice', 2, 4)];

    $result = ($this->move)(OrderStatus::Confirmed);

    expect($result->error)->toBe(OrderStatusError::InsufficientStock)
        ->and($result->details)->toBe(['lines' => [['product_id' => 3, 'name' => 'Rice', 'stock' => 2, 'quantity' => 4]]])
        ->and($this->unitOfWork->committed)->toBe([false])
        ->and($this->notifier->told)->toBe([]);
});

test('ac_7_12_a_lost_race_is_an_invalid_transition', function (string $age) {
    ($this->given)(OrderStatus::Pending, $age);
    $this->orders->lost = true;

    expect(($this->move)(OrderStatus::Confirmed)->error)->toBe(OrderStatusError::InvalidTransition)
        ->and($this->orders->taken)->toBe([])
        ->and($this->notifier->told)->toBe([]);
})->with(['fresh' => ['-1 hour'], 'expired, and the job was first' => ['-73 hours']]);

test('ac_7_14_an_action_at_72_hours_cancels_the_order_instead', function (OrderStatus $to) {
    ($this->given)(OrderStatus::Pending, '-72 hours');

    $result = ($this->move)($to);

    [[, $change]] = $this->orders->changes;
    expect($result->error)->toBe(OrderStatusError::OrderExpired)
        ->and([$change->to, $change->actorId, $change->at, $change->reasonCode, $change->reasonText])->toBe([OrderStatus::Cancelled, null, $this->now, ReasonCode::Expired, null])
        ->and($this->notifier->told)->toBe([[STATUS_STORE_USER, 1, $change], [STATUS_SUPPLIER_USER, 1, $change]])
        ->and($this->orders->taken)->toBe([])
        ->and($this->unitOfWork->committed)->toBe([true]);
})->with([OrderStatus::Confirmed, OrderStatus::Rejected, OrderStatus::Ready]);

test('ac_7_14_one_second_before_72_hours_the_order_can_be_confirmed', function () {
    ($this->given)(OrderStatus::Pending, '-71 hours -59 minutes -59 seconds');

    expect(($this->move)(OrderStatus::Confirmed)->ok)->toBeTrue();
});

test('ac_7_13_the_job_cancels_every_due_order_in_batches_of_100', function (int $due, int $batches) {
    foreach (range(1, $due) as $id) {
        ($this->given)(OrderStatus::Pending, '-72 hours', $id);
    }
    ($this->given)(OrderStatus::Pending, '-71 hours', 900);

    $result = ($this->expire)();

    expect($result)->toBe($due)
        ->and($this->orders->changes)->toHaveCount($due)
        ->and($this->notifier->told)->toHaveCount(2 * $due)
        ->and($this->orders->batches)->toBe(array_fill(0, $batches, ['2026-12-24 10:00:00', 100]))
        ->and($this->unitOfWork->committed)->toBe(array_fill(0, $batches, true));
})->with([[1, 1], [99, 1], [100, 2], [101, 2]]);

test('ac_7_13_the_job_does_not_count_an_order_it_lost', function () {
    ($this->given)(OrderStatus::Pending, '-72 hours');
    $this->orders->lost = true;

    expect(($this->expire)())->toBe(0)
        ->and($this->notifier->told)->toBe([]);
});
