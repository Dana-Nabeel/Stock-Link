<?php

use App\Domain\Identity\AccountError;
use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\ApprovalStatus;
use App\Domain\Identity\DeactivateAccount;
use App\Domain\Identity\Email;
use App\Domain\Identity\LoginAccount;
use App\Domain\Identity\Ports\AccountRepository;
use App\Domain\Identity\Ports\AccountSessions;
use App\Domain\Identity\Ports\AccountStatuses;
use App\Domain\Identity\ReactivateAccount;
use App\Domain\Identity\Role;
use App\Domain\Notifications\Ports\LiveConnections;
use App\Domain\Ordering\CancelAccountOrders;
use App\Domain\Ordering\IncomingOrder;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\Ports\AccountOrders;
use App\Domain\Ordering\Ports\CancellationNotifier;
use App\Domain\Ordering\Ports\OrderRepository;
use App\Domain\Ordering\ReasonCode;
use App\Domain\Ordering\StatusChange;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 11, the two use cases with in-memory ports: the order of the checks, what a change does and in which order,
 * and that a refusal does nothing. HTTP, the database and races are in tests/Feature.
 */

/** Every port of the two use cases; each write adds a line to `$log`. */
final class AccountWorld implements AccountOrders, AccountRepository, AccountSessions, AccountStatuses, AuditLog, CancellationNotifier, Clock, LiveConnections, OrderRepository, UnitOfWork
{
    /** @var array<int, LoginAccount> */
    public array $accounts = [];

    /** @var list<string> */
    public array $log = [];

    /** Another administrator changed the status first. */
    public bool $lost = false;

    public function run(callable $work): Result
    {
        $this->log[] = 'begin';
        $result = $work();
        $this->log[] = $result->ok ? 'commit' : 'rollback';

        return $result;
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-29 10:00:00', new DateTimeZone('UTC'));
    }

    public function findForLogin(Email $email): ?LoginAccount
    {
        throw new LogicException('Not used.');
    }

    public function findById(int $id): ?LoginAccount
    {
        return $this->accounts[$id] ?? null;
    }

    public function change(int $userId, AccountStatus $from, AccountStatus $to, DateTimeImmutable $at): bool
    {
        if ($this->lost) {
            return false;
        }
        $this->log[] = "status {$userId} {$from->value} {$to->value} ".$at->format('H:i');

        return true;
    }

    public function deleteAll(int $userId): void
    {
        $this->log[] = "sessions {$userId}";
    }

    public function close(int $userId): void
    {
        $this->log[] = "connections {$userId}";
    }

    public function record(?int $actorId, string $action, string $targetType, int $targetId, array $old, array $new): void
    {
        $this->log[] = "audit {$actorId} {$action} {$targetType} {$targetId} ".json_encode([$old, $new]);
    }

    public function lockOpen(int $userId): array
    {
        return [new IncomingOrder(1, 'SL-1', OrderStatus::Pending, $this->now(), 5, 8)];
    }

    public function returnStock(array $orderIds): void
    {
        throw new LogicException('Not used.');
    }

    public function changeStatus(IncomingOrder $order, StatusChange $change): bool
    {
        $this->log[] = "order {$order->id} {$change->to->value} {$change->actorId} {$change->reasonCode?->value} ".$change->at->format('H:i');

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

    public function accountDeactivated(int $userId, IncomingOrder $order, ReasonCode $reason): void
    {
        $this->log[] = "told {$userId}";
    }
}

beforeEach(function () {
    $this->world = $world = new AccountWorld;
    $this->given = fn (Role $role, ?ApprovalStatus $approval, AccountStatus $status) => $world->accounts[7] = new LoginAccount(7, $role, 'Owner', '', true, $approval, $status);
    $cancel = new CancelAccountOrders($world, $world, $world);
    $this->deactivate = fn (int $id = 7) => (new DeactivateAccount($world, $world, $world, $cancel, $world, $world, $world, $world))($id, 99);
    $this->reactivate = fn (int $id = 7) => (new ReactivateAccount($world, $world, $world, $world, $world))($id, 99);
});

test('ac_11_1_deactivation_does_every_step_in_one_transaction', function (Role $role, string $reason, int $told) {
    ($this->given)($role, ApprovalStatus::Approved, AccountStatus::Active);

    expect(($this->deactivate)()->ok)->toBeTrue()
        ->and($this->world->log)->toBe([
            'begin',
            'status 7 active suspended 10:00',
            "order 1 cancelled 99 {$reason} 10:00",
            "told {$told}",
            'sessions 7',
            'audit 99 account.deactivated user 7 [{"status":"active"},{"status":"suspended"}]',
            'commit',
            'connections 7',
        ]);
})->with([
    'supplier' => [Role::Supplier, 'supplier_deactivated', 5],
    'store' => [Role::Store, 'store_deactivated', 8],
]);

test('ac_11_4_reactivation_changes_the_status_only', function (Role $role) {
    ($this->given)($role, ApprovalStatus::Approved, AccountStatus::Suspended);

    expect(($this->reactivate)()->ok)->toBeTrue()
        ->and($this->world->log)->toBe([
            'begin',
            'status 7 suspended active 10:00',
            'audit 99 account.reactivated user 7 [{"status":"suspended"},{"status":"active"}]',
            'commit',
        ]);
})->with([Role::Supplier, Role::Store]);

test('ac_11_5_an_administrator_cannot_be_deactivated', function (AccountStatus $status) {
    ($this->given)(Role::Admin, null, $status);

    expect(($this->deactivate)()->error)->toBe(AccountError::CannotDeactivateAdmin)
        ->and($this->world->log)->toBe(['begin', 'rollback']);
})->with([AccountStatus::Active, AccountStatus::Suspended]);

test('ac_11_6_the_second_change_is_refused', function () {
    ($this->given)(Role::Supplier, ApprovalStatus::Approved, AccountStatus::Suspended);
    expect(($this->deactivate)()->error)->toBe(AccountError::AlreadySuspended);

    ($this->given)(Role::Supplier, ApprovalStatus::Approved, AccountStatus::Active);
    expect(($this->reactivate)()->error)->toBe(AccountError::AlreadyActive)
        ->and($this->world->log)->toBe(['begin', 'rollback', 'begin', 'rollback']);
});

test('ac_11_6_an_active_administrator_is_already_active', function () {
    ($this->given)(Role::Admin, null, AccountStatus::Active);

    expect(($this->reactivate)()->error)->toBe(AccountError::AlreadyActive);
});

test('ac_11_6_losing_the_race_is_refused', function () {
    $this->world->lost = true;
    ($this->given)(Role::Store, ApprovalStatus::Approved, AccountStatus::Active);
    expect(($this->deactivate)()->error)->toBe(AccountError::AlreadySuspended);

    ($this->given)(Role::Store, ApprovalStatus::Approved, AccountStatus::Suspended);
    expect(($this->reactivate)()->error)->toBe(AccountError::AlreadyActive)
        ->and($this->world->log)->toBe(['begin', 'rollback', 'begin', 'rollback']);
});

test('ac_11_7_only_an_approved_account_can_be_changed', function (ApprovalStatus $approval, AccountStatus $status) {
    ($this->given)(Role::Supplier, $approval, $status);

    expect(($this->deactivate)()->error)->toBe(AccountError::NotApproved)
        ->and(($this->reactivate)()->error)->toBe(AccountError::NotApproved)
        ->and($this->world->log)->toBe(['begin', 'rollback', 'begin', 'rollback']);
})->with([ApprovalStatus::Pending, ApprovalStatus::Rejected])->with([AccountStatus::Active, AccountStatus::Suspended]);

test('sec_11_an_unknown_account_is_not_found', function () {
    expect(($this->deactivate)(404)->error)->toBe(AccountError::NotFound)
        ->and(($this->reactivate)(404)->error)->toBe(AccountError::NotFound)
        ->and($this->world->log)->toBe(['begin', 'rollback', 'begin', 'rollback']);
});
