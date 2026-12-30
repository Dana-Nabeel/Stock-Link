<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\AccountRepository;
use App\Domain\Identity\Ports\AccountSessions;
use App\Domain\Identity\Ports\AccountStatuses;
use App\Domain\Notifications\Ports\LiveConnections;
use App\Domain\Ordering\CancelAccountOrders;
use App\Domain\Ordering\ReasonCode;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/**
 * Story 11: an administrator suspends an approved supplier or store (domain invariant 10). In one transaction the
 * account is suspended, its open orders are cancelled, its sessions are deleted and the audit entry is written. The
 * status changes first: from then on nothing new can be submitted to the account, so no open order is missed. Its live
 * connections close after the commit, because Reverb cannot be rolled back.
 */
final readonly class DeactivateAccount
{
    public function __construct(
        private AccountRepository $accounts,
        private AccountStatuses $statuses,
        private AccountSessions $sessions,
        private CancelAccountOrders $cancelOrders,
        private LiveConnections $connections,
        private AuditLog $audit,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, AccountError> */
    public function __invoke(int $userId, int $administratorId): Result
    {
        $result = $this->unitOfWork->run(function () use ($userId, $administratorId): Result {
            $account = $this->accounts->findById($userId);
            $refusal = match (true) {
                $account === null => AccountError::NotFound,
                $account->role === Role::Admin => AccountError::CannotDeactivateAdmin,
                $account->approvalStatus !== ApprovalStatus::Approved => AccountError::NotApproved,
                $account->status === AccountStatus::Suspended => AccountError::AlreadySuspended,
                default => null,
            };
            if ($refusal !== null) {
                return Result::fail($refusal);
            }

            $now = $this->clock->now();
            if (! $this->statuses->change($userId, AccountStatus::Active, AccountStatus::Suspended, $now)) {
                return Result::fail(AccountError::AlreadySuspended);
            }
            $reason = $account->role === Role::Supplier ? ReasonCode::SupplierDeactivated : ReasonCode::StoreDeactivated;
            ($this->cancelOrders)($userId, $reason, $administratorId, $now);
            $this->sessions->deleteAll($userId);
            $this->audit->record($administratorId, 'account.deactivated', 'user', $userId,
                ['status' => AccountStatus::Active->value], ['status' => AccountStatus::Suspended->value]);

            return Result::ok();
        });
        if ($result->ok) {
            $this->connections->close($userId);
        }

        return $result;
    }
}
